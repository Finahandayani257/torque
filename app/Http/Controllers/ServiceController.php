<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Service;
use App\Services\ServiceDesk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['done', 'canceled'], true) ? $request->query('status') : null;

        $services = Service::with('lines')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                    ->orWhere('plate', 'like', '%'.ServiceDesk::normalizePlate($q).'%')
                    ->orWhere('customer_name', 'like', "%{$q}%");
            }))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('services.index', ['services' => $services, 'filters' => compact('q', 'status')]);
    }

    public function create(): View
    {
        return view('services.create', [
            'items' => Item::withStock()->orderBy('items.name')->get(),
            'plates' => Service::select('plate', 'customer_name', 'customer_phone', 'vehicle')->latest()->limit(200)->get()->unique('plate')->values(),
        ]);
    }

    public function store(Request $request, ServiceDesk $desk): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'vehicle' => ['nullable', 'string', 'max:80'],
            'plate' => ['required', 'string', 'max:15'],
            'complaint' => ['nullable', 'string', 'max:255'],
            'labor_fee' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'lines' => ['nullable', 'array', 'max:30'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $data['lines'] = array_values($data['lines'] ?? []);

        if (! $data['lines'] && (int) ($data['labor_fee'] ?? 0) === 0) {
            return back()->withInput()->withErrors(['lines' => 'Isi minimal satu barang atau biaya jasa.']);
        }

        $service = $desk->record($data, $request->user());

        return redirect()->route('services.show', $service)->with('success', "Servis {$service->number} tersimpan, stok sudah dikurangi.");
    }

    public function show(Service $service): View
    {
        $service->load(['lines', 'user']);

        $history = Service::where('plate', $service->plate)->whereKeyNot($service->id)->with('lines')->latest()->limit(5)->get();

        return view('services.show', ['service' => $service, 'history' => $history]);
    }

    public function print(Service $service): View
    {
        return view('services.print', ['service' => $service->load(['lines', 'user'])]);
    }

    public function cancel(Request $request, Service $service, ServiceDesk $desk): RedirectResponse
    {
        if ($service->is_canceled) {
            return back()->with('error', 'Servis ini sudah dibatalkan.');
        }

        $desk->cancel($service, $request->user());

        return back()->with('success', "Servis {$service->number} dibatalkan dan stok dikembalikan.");
    }
}
