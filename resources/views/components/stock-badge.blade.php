@props(['status'])
@php $label = ['ok' => 'AMAN', 'low' => 'MENIPIS', 'out' => 'HABIS'][$status] ?? strtoupper($status); @endphp
<span class="badge badge--{{ $status }}"><span class="badge__dot" aria-hidden="true"></span>{{ $label }}</span>
