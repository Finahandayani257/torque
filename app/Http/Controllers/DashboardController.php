<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Service;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stats = [
            'items' => Item::count(),
            'low' => Item::lowStock()->count(),
            'out' => Item::status('out')->count(),
            'today' => StockMovement::whereDate('created_at', today())->count(),
            'services_today' => Service::where('status', '!=', 'canceled')->whereDate('created_at', today())->count(),
            'queue' => Service::whereIn('status', ['waiting', 'working'])->count(),
            'unpaid_count' => Service::unpaid()->count(),
            'unpaid_due' => (int) Service::unpaid()->selectRaw('COALESCE(SUM('.Service::TOTAL_SQL.' - '.Service::PAID_SQL.'), 0) as due')->value('due'),
            'value' => (int) DB::table('items')
                ->selectRaw('COALESCE(SUM(items.buy_price * '.Item::STOCK_SQL.'), 0) as total')
                ->value('total'),
        ];

        $lowItems = Item::withStock()
            ->lowStock()
            ->orderByRaw('('.Item::STOCK_SQL.' - items.min_stock) asc')
            ->limit(6)
            ->get();

        $recent = StockMovement::with(['item', 'user'])->latest()->limit(6)->get();

        // Pemasukan servis (servis yang dibatalkan tidak dihitung): 14 hari terakhir,
        // bulan lalu (per hari), atau tahun lalu (per bulan).
        $period = in_array($request->query('periode'), ['bulan-lalu', 'tahun-lalu'], true) ? $request->query('periode') : '14-hari';

        if ($period === 'bulan-lalu') {
            $start = today()->subMonthNoOverflow()->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $unit = 'day';
            $title = ucfirst($start->locale('id')->translatedFormat('F Y'));
        } elseif ($period === 'tahun-lalu') {
            $start = today()->subYear()->startOfYear();
            $end = $start->copy()->endOfYear();
            $unit = 'month';
            $title = 'Tahun '.$start->year;
        } else {
            $start = today()->subDays(13);
            $end = today()->endOfDay();
            $unit = 'day';
            $title = '14 hari terakhir';
        }

        $services = Service::with('lines')
            ->where('status', 'done')
            ->whereBetween('created_at', [$start, $end])
            ->get()
            ->groupBy(fn ($s) => $unit === 'month' ? $s->created_at->format('Y-m') : $s->created_at->toDateString());

        $chart = collect();
        for ($d = $start->copy(); $d->lte($end); $unit === 'month' ? $d->addMonthNoOverflow() : $d->addDay()) {
            $list = $services->get($unit === 'month' ? $d->format('Y-m') : $d->toDateString(), collect());
            $chart->push([
                'label' => $unit === 'month' ? $d->locale('id')->translatedFormat('M') : $d->format('j'),
                'full' => $unit === 'month' ? ucfirst($d->locale('id')->translatedFormat('F Y')) : $d->locale('id')->translatedFormat('j M'),
                'count' => $list->count(),
                'total' => (int) $list->sum(fn ($s) => $s->total),
                'today' => $period === '14-hari' && $d->isToday(),
            ]);
        }

        // Selain 14 hari, yang disorot adalah titik tertinggi (kalau ada pemasukan).
        $chartMax = max(1, (int) $chart->max('total'));
        if ($period !== '14-hari' && $chart->max('total') > 0) {
            $peak = $chart->search(fn ($r) => $r['total'] === $chart->max('total'));
            $chart = $chart->map(function ($r, $i) use ($peak) { $r['today'] = $i === $peak; return $r; });
        }
        $chartTotal = (int) $chart->sum('total');
        $chartCount = (int) $chart->sum('count');
        $chartCols = $chart->count();

        $recentServices = Service::with(['lines', 'payments'])->latest()->limit(5)->get();

        return view('dashboard', compact('stats', 'lowItems', 'recent', 'chart', 'chartMax', 'chartTotal', 'chartCount', 'chartCols', 'period', 'title', 'recentServices'));
    }
}
