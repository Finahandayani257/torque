<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovementController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = in_array($request->query('type'), ['in', 'out', 'adj'], true) ? $request->query('type') : null;

        $movements = StockMovement::with(['item', 'user', 'supplier'])
            ->when($q !== '', fn ($query) => $query->whereHas('item', fn ($i) => $i
                ->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%")))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('movements.index', ['movements' => $movements, 'filters' => compact('q', 'type')]);
    }

    public function create(Request $request): View
    {
        return view('movements.create', [
            'items' => Item::withStock()->orderBy('items.name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'selected' => (int) $request->query('item'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $item = DB::transaction(function () use ($data, $request) {
            $item = Item::lockForUpdate()->findOrFail($data['item_id']);
            $stock = (int) $item->movements()->sum('quantity');

            if ($data['type'] === 'out' && $data['quantity'] > $stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak cukup. Tersedia {$stock} {$item->unit}.",
                ]);
            }

            StockMovement::create([
                'item_id' => $item->id,
                'user_id' => $request->user()->id,
                'supplier_id' => $data['type'] === 'in' ? ($data['supplier_id'] ?? null) : null,
                'type' => $data['type'],
                'quantity' => $data['type'] === 'in' ? $data['quantity'] : -$data['quantity'],
                'note' => $data['note'] ?? null,
            ]);

            return $item;
        });

        $label = $data['type'] === 'in' ? 'masuk' : 'keluar';

        return back()->with('success', "Mutasi {$label} {$data['quantity']} {$item->unit} untuk {$item->name} tersimpan.");
    }
}
