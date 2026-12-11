<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Service;
use App\Models\ServicePayment;
use App\Services\ServiceDesk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['open', 'waiting', 'working', 'done', 'canceled'], true) ? $request->query('status') : null;
        $payment = $request->query('payment') === 'unpaid' ? 'unpaid' : null;

        $services = Service::with(['lines', 'payments'])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                    ->orWhere('plate', 'like', '%'.ServiceDesk::normalizePlate($q).'%')
                    ->orWhere('customer_name', 'like', "%{$q}%");
            }))
            ->when($status === 'open', fn ($query) => $query->whereIn('status', ['waiting', 'working']))
            ->when($status && $status !== 'open', fn ($query) => $query->where('status', $status))
            ->when($payment, fn ($query) => $query->unpaid())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('services.index', ['services' => $services, 'filters' => compact('q', 'status', 'payment')]);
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
            'status' => ['nullable', 'in:waiting,working,done'],
            'paid' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'method' => ['nullable', 'in:cash,transfer,qris'],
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
        $service->load(['lines', 'user', 'payments.user']);

        $history = Service::where('plate', $service->plate)->whereKeyNot($service->id)->with(['lines', 'payments'])->latest()->limit(5)->get();

        return view('services.show', ['service' => $service, 'history' => $history]);
    }

    public function print(Service $service): View
    {
        return view('services.print', ['service' => $service->load(['lines', 'user', 'payments'])]);
    }

    public function cancel(Request $request, Service $service, ServiceDesk $desk): RedirectResponse
    {
        if ($service->is_canceled) {
            return back()->with('error', 'Servis ini sudah dibatalkan.');
        }

        if ($service->payments()->exists()) {
            return back()->with('error', 'Servis ini sudah ada pembayarannya. Hapus pembayaran dulu sebelum membatalkan.');
        }

        $desk->cancel($service, $request->user());

        return back()->with('success', "Servis {$service->number} dibatalkan dan stok dikembalikan.");
    }

    public function status(Request $request, Service $service, ServiceDesk $desk): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:working,done']]);

        $service = $desk->advance($service, $data['status']);

        return back()->with('success', "Servis {$service->number} sekarang berstatus {$service->status_label}.");
    }

    public function pay(Request $request, Service $service, ServiceDesk $desk): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'method' => ['required', 'in:cash,transfer,qris'],
        ]);

        $payment = $desk->pay($service, (int) $data['amount'], $data['method'], $request->user());

        return back()->with('success', 'Pembayaran '.\App\Support\Access::rupiah($payment->amount).' ('.$payment->method_label.') dicatat.');
    }

    public function unpay(Service $service, ServicePayment $payment): RedirectResponse
    {
        abort_unless($payment->service_id === $service->id, 404);

        $payment->delete();

        return back()->with('success', 'Pembayaran dihapus.');
    }
}
