<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->range($request);
        $fromAt = $from->copy()->startOfDay();
        $toAt = $to->copy()->endOfDay();

        $base = DB::table('services')->where('services.status', 'done')->whereBetween('services.created_at', [$fromAt, $toAt]);

        $count = (clone $base)->count();
        $labor = (int) (clone $base)->sum('services.labor_fee');

        $parts = (clone $base)
            ->join('service_items', 'service_items.service_id', '=', 'services.id')
            ->selectRaw('COALESCE(SUM(service_items.quantity * service_items.unit_price), 0) as revenue, COALESCE(SUM(service_items.quantity * service_items.unit_cost), 0) as cost')
            ->first();

        $summary = [
            'services' => $count,
            'revenue' => $labor + (int) $parts->revenue,
            'labor' => $labor,
            'parts_revenue' => (int) $parts->revenue,
            // Laba kotor = jasa + (harga jual - harga beli) barang yang dipakai
            'profit' => $labor + (int) $parts->revenue - (int) $parts->cost,
        ];

        // Pendapatan per hari untuk grafik batang
        $perDay = (clone $base)
            ->leftJoin('service_items', 'service_items.service_id', '=', 'services.id')
            ->selectRaw('DATE(services.created_at) as day')
            ->selectRaw('COUNT(DISTINCT services.id) as n')
            ->selectRaw('COALESCE(SUM(service_items.quantity * service_items.unit_price), 0) as parts')
            ->groupBy('day')
            ->orderBy('day')
            ->get();
        $laborPerDay = (clone $base)->selectRaw('DATE(created_at) as day, SUM(labor_fee) as labor')->groupBy('day')->pluck('labor', 'day');
        $daily = $perDay->map(fn ($r) => ['day' => $r->day, 'n' => (int) $r->n, 'total' => (int) $r->parts + (int) ($laborPerDay[$r->day] ?? 0)]);

        $top = DB::table('stock_movements')
            ->join('items', 'items.id', '=', 'stock_movements.item_id')
            ->where('stock_movements.type', 'out')
            ->whereBetween('stock_movements.created_at', [$fromAt, $toAt])
            ->selectRaw('items.id, items.name, items.sku, items.unit, -SUM(stock_movements.quantity) as qty')
            ->groupBy('items.id', 'items.name', 'items.sku', 'items.unit')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        // Mengendap: masih ada stok, tapi tidak ada barang keluar 30 hari terakhir.
        $dormant = Item::withStock()
            ->whereRaw(Item::STOCK_SQL.' > 0')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('stock_movements as m')
                    ->whereColumn('m.item_id', 'items.id')
                    ->where('m.type', 'out')
                    ->where('m.created_at', '>=', now()->subDays(30));
            })
            ->orderByRaw('('.Item::STOCK_SQL.' * items.buy_price) desc')
            ->limit(8)
            ->get();

        return view('reports.index', [
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'daily' => $daily,
            'top' => $top,
            'dormant' => $dormant,
        ]);
    }

    public function exportServices(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        $rows = DB::table('services')
            ->leftJoin('service_items', 'service_items.service_id', '=', 'services.id')
            ->whereBetween('services.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupBy('services.id', 'services.number', 'services.created_at', 'services.customer_name', 'services.plate', 'services.vehicle', 'services.labor_fee', 'services.status')
            ->orderBy('services.created_at')
            ->selectRaw('services.number, services.created_at, services.customer_name, services.plate, services.vehicle, services.labor_fee, services.status')
            ->selectRaw('COALESCE(SUM(service_items.quantity * service_items.unit_price), 0) as parts')
            ->selectRaw('COALESCE(SUM(service_items.quantity * service_items.unit_cost), 0) as cost')
            ->cursor();

        return $this->csv('servis_'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv',
            ['No. Servis', 'Tanggal', 'Pelanggan', 'Plat', 'Kendaraan', 'Jasa', 'Barang', 'Total', 'Modal barang', 'Laba kotor', 'Status'],
            function ($out) use ($rows) {
                foreach ($rows as $r) {
                    $total = $r->labor_fee + $r->parts;
                    fputcsv($out, [$r->number, Carbon::parse($r->created_at)->format('Y-m-d H:i'), $r->customer_name, $r->plate, $r->vehicle, $r->labor_fee, $r->parts, $total, $r->cost, $total - $r->cost, $r->status === 'done' ? 'Selesai' : 'Dibatalkan']);
                }
            });
    }

    public function exportStock(): StreamedResponse
    {
        $items = Item::withStock()->with('supplier')->orderBy('items.name')->cursor();

        return $this->csv('stok_'.now()->format('Ymd').'.csv',
            ['Kode', 'Nama', 'Kategori', 'Satuan', 'Stok', 'Batas minimum', 'Status', 'Harga beli', 'Harga jual', 'Nilai persediaan', 'Rak', 'Supplier'],
            function ($out) use ($items) {
                foreach ($items as $i) {
                    fputcsv($out, [$i->sku, $i->name, $i->category, $i->unit, $i->stock_qty, $i->min_stock, ['ok' => 'Aman', 'low' => 'Menipis', 'out' => 'Habis'][$i->stock_status], $i->buy_price, $i->sell_price, $i->stock_qty * $i->buy_price, $i->location, $i->supplier?->name]);
                }
            });
    }

    /** CSV dengan BOM UTF-8 agar langsung terbaca benar di Excel. */
    private function csv(string $filename, array $header, callable $write): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $write) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            $write($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $parse = function (?string $v, Carbon $default) {
            try {
                return $v ? Carbon::createFromFormat('Y-m-d', $v)->startOfDay() : $default;
            } catch (\Throwable) {
                return $default;
            }
        };

        $from = $parse($request->query('from'), now()->startOfMonth());
        $to = $parse($request->query('to'), now()->startOfDay());

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }
}
