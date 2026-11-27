<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    private const SORTS = [
        'name' => 'Nama A–Z',
        'newest' => 'Terbaru',
        'stock_asc' => 'Stok tersedikit',
        'stock_desc' => 'Stok terbanyak',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $category = in_array($request->query('category'), Item::CATEGORIES, true) ? $request->query('category') : null;
        $status = in_array($request->query('status'), ['ok', 'low', 'out'], true) ? $request->query('status') : null;
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'name';

        $items = Item::withStock()
            ->with('supplier')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('items.name', 'like', "%{$q}%")->orWhere('items.sku', 'like', "%{$q}%");
            }))
            ->when($category, fn ($query) => $query->where('items.category', $category))
            ->status($status)
            ->when($sort === 'name', fn ($query) => $query->orderBy('items.name'))
            ->when($sort === 'newest', fn ($query) => $query->latest('items.created_at'))
            ->when($sort === 'stock_asc', fn ($query) => $query->orderByRaw(Item::STOCK_SQL.' asc'))
            ->when($sort === 'stock_desc', fn ($query) => $query->orderByRaw(Item::STOCK_SQL.' desc'))
            ->paginate(10)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'filters' => compact('q', 'category', 'status', 'sort'),
            'categories' => Item::CATEGORIES,
            'sorts' => self::SORTS,
        ]);
    }

    public function create(): View
    {
        return view('items.create', $this->formData(new Item(['min_stock' => 5, 'unit' => 'Pcs'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + ['initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000']]);
        $initial = (int) ($data['initial_stock'] ?? 0);
        unset($data['initial_stock'], $data['photo']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('items', 'public');
        }

        $item = DB::transaction(function () use ($data, $initial, $request) {
            $item = Item::create($data);

            if ($initial > 0) {
                $item->movements()->create([
                    'user_id' => $request->user()->id,
                    'supplier_id' => $item->supplier_id,
                    'type' => 'in',
                    'quantity' => $initial,
                    'note' => 'Stok awal',
                ]);
            }

            return $item;
        });

        return redirect()->route('items.show', $item)->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(Item $item): View
    {
        $item = Item::withStock()->with('supplier')->findOrFail($item->id);
        $movements = $item->movements()->with(['user', 'supplier'])->latest()->paginate(8);

        return view('items.show', [
            'item' => $item,
            'movements' => $movements,
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function edit(Item $item): View
    {
        return view('items.edit', $this->formData($item));
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $data = $request->validate($this->rules($item) + ['remove_photo' => ['nullable', 'boolean']]);
        unset($data['photo'], $data['remove_photo']);

        if ($request->hasFile('photo')) {
            $this->deletePhoto($item);
            $data['photo'] = $request->file('photo')->store('items', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhoto($item);
            $data['photo'] = null;
        }

        $item->update($data);

        return redirect()->route('items.show', $item)->with('success', 'Data barang diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        $this->deletePhoto($item);
        $item->delete(); // riwayat mutasi ikut terhapus (cascade)

        return redirect()->route('items.index')->with('success', "Barang {$item->name} dihapus.");
    }

    private function rules(?Item $item = null): array
    {
        return [
            'sku' => ['required', 'string', 'max:30', Rule::unique('items', 'sku')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(Item::CATEGORIES)],
            'unit' => ['required', Rule::in(Item::UNITS)],
            'buy_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'sell_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'location' => ['nullable', 'string', 'max:40'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    private function deletePhoto(Item $item): void
    {
        if ($item->photo) {
            Storage::disk('public')->delete($item->photo);
        }
    }

    private function formData(Item $item): array
    {
        return [
            'item' => $item,
            'categories' => Item::CATEGORIES,
            'units' => Item::UNITS,
            'suppliers' => Supplier::orderBy('name')->get(),
        ];
    }
}
