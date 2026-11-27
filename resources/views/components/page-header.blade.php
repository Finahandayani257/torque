@props(['title', 'subtitle' => null])
<header class="page-head">
    <div>
        <h1 class="h1">{{ $title }}</h1>
        @if ($subtitle)<p class="muted">{{ $subtitle }}</p>@endif
    </div>
    @if (trim((string) $slot) !== '')
        <div class="page-head__actions">{{ $slot }}</div>
    @endif
</header>
