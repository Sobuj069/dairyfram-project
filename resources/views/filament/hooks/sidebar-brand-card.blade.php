@php
    $farm = \App\Models\FarmSetting::current();
    $initials = collect(explode(' ', trim($farm->farm_name)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'DF';
@endphp

<div class="h-org-card" x-show="$store.sidebar.isOpen">
    <div class="h-org-avatar">{{ $initials }}</div>
    <div class="h-org-meta">
        <div class="h-org-title">{{ $farm->farm_name }}</div>
        <div class="h-org-sub">{{ __('Cow') }} · {{ __('Goat') }} · {{ __('Broiler') }} · {{ __('Duck') }}</div>
    </div>
</div>
