@props(['service'])
@php
    $map = ['waiting' => 'badge--wait', 'working' => 'badge--work', 'done' => 'badge--ok', 'canceled' => 'badge--out'];
@endphp
<span class="badge {{ $map[$service->status] ?? '' }}"><span class="badge__dot" aria-hidden="true"></span>{{ $service->status_label }}</span>
