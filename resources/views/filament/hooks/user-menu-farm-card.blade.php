@php
    $activeFarm = \App\Support\FarmContext::activeFarm();
    $farmName = $activeFarm?->name ?? \App\Models\FarmSetting::current()->farm_name;
    $initials = collect(explode(' ', trim($farmName)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'DF';
    $animalCount = \App\Models\Animal::living()->count();
    $birdCount = (int) \App\Models\Batch::where('status', \App\Models\Batch::STATUS_RUNNING)->sum('current_qty');
    $canSettings = \App\Support\RoleAccess::allows(\App\Support\RoleAccess::ADMIN_ONLY);
@endphp

<a href="{{ $canSettings ? \App\Filament\Resources\Farms\FarmResource::getUrl() : \App\Filament\Pages\Dashboard::getUrl() }}"
   class="h-menu-farm-card">
    <span class="h-topbar-farm-avatar">{{ $initials }}</span>
    <span class="h-menu-farm-meta">
        <span class="h-menu-farm-name">{{ $farmName }}</span>
        <span class="h-menu-farm-sub">
            <span class="h-org-dot"></span>
            <span>{{ $animalCount }} {{ __('Animals') }} · {{ number_format($birdCount) }} {{ __('Poultry') }}</span>
        </span>
    </span>
</a>
