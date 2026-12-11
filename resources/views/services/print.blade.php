<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $service->number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; font: 14px/1.5 'Inter', Arial, sans-serif; color: #111; background: #fff; }
        .nota { max-width: 560px; margin: 0 auto; }
        h1 { font-size: 20px; letter-spacing: .12em; margin: 0; }
        .sub { color: #555; font-size: 12px; margin: 2px 0 18px; }
        table { width: 100%; border-collapse: collapse; margin: 14px 0; }
        th, td { padding: 6px 4px; text-align: left; border-bottom: 1px solid #ddd; }
        th { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #555; }
        .num { text-align: right; white-space: nowrap; }
        .meta { display: grid; grid-template-columns: 110px 1fr; gap: 2px 8px; font-size: 13px; }
        .meta dt { color: #555; margin: 0; } .meta dd { margin: 0; }
        .total td { font-weight: 700; border-top: 2px solid #111; border-bottom: 0; font-size: 15px; }
        .canceled { border: 2px solid #c00; color: #c00; padding: 6px 10px; display: inline-block; margin-bottom: 10px; font-weight: 700; }
        .foot { margin-top: 24px; font-size: 12px; color: #555; text-align: center; }
        .actions { text-align: center; margin-bottom: 18px; }
        button { padding: 8px 18px; font: inherit; cursor: pointer; }
        @media print { .actions { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<div class="nota">
    <div class="actions"><button type="button" onclick="window.print()">Cetak</button></div>
    <h1>TORQUE</h1>
    <p class="sub">Nota servis · {{ $service->number }} · {{ $service->created_at->format('d M Y, H:i') }} · {{ $service->status_label }}</p>
    @if ($service->is_canceled)<div class="canceled">DIBATALKAN</div>@endif

    <dl class="meta">
        <dt>Pelanggan</dt><dd>{{ $service->customer_name }}{{ $service->customer_phone ? ' · '.$service->customer_phone : '' }}</dd>
        <dt>Kendaraan</dt><dd>{{ $service->plate }}{{ $service->vehicle ? ' · '.$service->vehicle : '' }}</dd>
        <dt>Pekerjaan</dt><dd>{{ $service->complaint ?: '—' }}</dd>
    </dl>

    <table>
        <thead><tr><th>Barang</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        @foreach ($service->lines as $l)
            <tr><td>{{ $l->item_name }}</td><td class="num">{{ $l->quantity }}</td><td class="num">{{ \App\Support\Access::rupiah($l->unit_price) }}</td><td class="num">{{ \App\Support\Access::rupiah($l->subtotal) }}</td></tr>
        @endforeach
        <tr><td colspan="3">Biaya jasa</td><td class="num">{{ \App\Support\Access::rupiah($service->labor_fee) }}</td></tr>
        <tr class="total"><td colspan="3">TOTAL</td><td class="num">{{ \App\Support\Access::rupiah($service->total) }}</td></tr>
        @unless ($service->is_canceled)
            @foreach ($service->payments as $pay)
                <tr><td colspan="3">Dibayar {{ $pay->paid_at->format('d M Y') }} ({{ $pay->method_label }})</td><td class="num">{{ \App\Support\Access::rupiah($pay->amount) }}</td></tr>
            @endforeach
            <tr class="total"><td colspan="3">{{ $service->balance === 0 ? 'LUNAS' : 'SISA TAGIHAN' }}</td><td class="num">{{ $service->balance === 0 ? '—' : \App\Support\Access::rupiah($service->balance) }}</td></tr>
        @endunless
        </tbody>
    </table>
    <p class="foot">Terima kasih. Dilayani oleh {{ $service->user->name ?? '—' }}.</p>
</div>
</body>
</html>
