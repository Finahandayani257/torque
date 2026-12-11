@props(['service'])
@php
    $state = $service->payment_state;
    $map = ['paid' => ['badge--ok', 'Lunas'], 'partial' => ['badge--low', 'Sebagian'], 'unpaid' => ['badge--wait', 'Belum bayar']];
@endphp
@if ($state)
    <span class="badge {{ $map[$state][0] }}">{{ $map[$state][1] }}</span>
@else
    <span class="muted">—</span>
@endif
