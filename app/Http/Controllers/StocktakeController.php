<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StocktakeController extends Controller
{
    public function index(Request $request): View
    {
        $category = in_array($request->query('category'), Item::CATEGORIES, true) ? $request->query('category') : null;

        return view('stocktake.index', [
            'items' => Item::withStock()->when($category, fn ($q) => $q->where('items.category', $category))->orderBy('items.location')->orderBy('items.name')->get(),
            'categories' => Item::CATEGORIES,
            'category' => $category,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'counts' => ['required', 'array'],
            'counts.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:150'],
        ]);

        $counts = array_filter($data['counts'], fn ($v) => $v !== null && $v !== '');

        if (! $counts) {
            return back()->with('error', 'Belum ada hitungan fisik yang diisi.');
        }

        $changed = DB::transaction(function () use ($counts, $data, $request) {
            $changed = 0;

            foreach (Item::lockForUpdate()->whereIn('id', array_keys($counts))->get() as $item) {
                $system = (int) $item->movements()->sum('quantity');
                $physical = (int) $counts[$item->id];
                $diff = $physical - $system;

                if ($diff === 0) {
                    continue;
                }

                StockMovement::create([
                    'item_id' => $item->id,
                    'user_id' => $request->user()->id,
                    'type' => 'adj',
                    'quantity' => $diff,
                    'note' => trim('Stok opname: sistem '.$system.', fisik '.$physical.($data['note'] ? ' — '.$data['note'] : '')),
                ]);
                $changed++;
            }

            return $changed;
        });

        return redirect()->route('stocktake.index')->with('success', $changed
            ? "Stok opname selesai. {$changed} barang disesuaikan."
            : 'Stok opname selesai. Semua hitungan sama dengan sistem, tidak ada penyesuaian.');
    }
}
