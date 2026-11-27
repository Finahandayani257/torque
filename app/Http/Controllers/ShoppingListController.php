<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Contracts\View\View;

class ShoppingListController extends Controller
{
    public function __invoke(): View
    {
        $items = Item::withStock()->with('supplier')->lowStock()->orderBy('items.name')->get()
            ->each(function (Item $item) {
                // Saran: restok sampai dua kali batas minimum.
                $item->suggested = max(($item->min_stock * 2) - $item->stock_qty, 1);
            });

        $groups = $items->groupBy(fn (Item $i) => $i->supplier_id ?? 0)->map(function ($rows) {
            $supplier = $rows->first()->supplier;
            $lines = $rows->map(fn ($i) => "- {$i->name} ({$i->sku}): {$i->suggested} {$i->unit}")->implode("\n");
            $message = "Halo, saya mau pesan:\n{$lines}\nTerima kasih.";
            $phone = $supplier?->phone ? preg_replace('/\D+/', '', $supplier->phone) : null;
            if ($phone && str_starts_with($phone, '0')) {
                $phone = '62'.substr($phone, 1);
            }

            return [
                'supplier' => $supplier,
                'items' => $rows,
                'message' => $message,
                'whatsapp' => $phone ? 'https://wa.me/'.$phone.'?text='.rawurlencode($message) : null,
                'estimate' => $rows->sum(fn ($i) => $i->suggested * $i->buy_price),
            ];
        })->sortBy(fn ($g) => $g['supplier']?->name ?? 'zzz')->values();

        return view('shopping.index', ['groups' => $groups, 'total' => $items->count()]);
    }
}
