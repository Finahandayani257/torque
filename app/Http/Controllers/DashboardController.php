<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Service;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'items' => Item::count(),
            'low' => Item::lowStock()->count(),
            'out' => Item::status('out')->count(),
            'today' => StockMovement::whereDate('created_at', today())->count(),
            'services_today' => Service::where('status', 'done')->whereDate('created_at', today())->count(),
            'value' => (int) DB::table('items')
                ->selectRaw('COALESCE(SUM(items.buy_price * '.Item::STOCK_SQL.'), 0) as total')
                ->value('total'),
        ];

        $lowItems = Item::withStock()
            ->lowStock()
            ->orderByRaw('('.Item::STOCK_SQL.' - items.min_stock) asc')
            ->limit(6)
            ->get();

        $recent = StockMovement::with(['item', 'user'])->latest()->limit(8)->get();

        // Pemasukan servis 14 hari terakhir (servis yang dibatalkan tidak dihitung).
        $from = today()->subDays(13);
        $byDay = Service::with('lines')
            ->where('status', 'done')
            ->where('created_at', '>=', $from)
            ->get()
            ->groupBy(fn ($s) => $s->created_at->toDateString());

        $chart = collect(range(13, 0))->map(function ($ago) use ($byDay) {
            $day = today()->subDays($ago);
            $list = $byDay->get($day->toDateString(), collect());

            return [
                'label' => $day->format('j'),
                'full' => $day->locale('id')->translatedFormat('j M'),
                'count' => $list->count(),
                'total' => (int) $list->sum(fn ($s) => $s->total),
                'today' => $ago === 0,
            ];
        });
        $chartMax = max(1, (int) $chart->max('total'));

        $recentServices = Service::with('lines')->latest()->limit(5)->get();

        return view('dashboard', compact('stats', 'lowItems', 'recent', 'chart', 'chartMax', 'recentServices'));
    }
}
