@php
    $farm = \App\Models\FarmSetting::current();
    $initials = collect(explode(' ', trim($farm->farm_name)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'DF';
    $animalCount = \App\Models\Animal::living()->count();
    $birdCount = (int) \App\Models\Batch::where('status', \App\Models\Batch::STATUS_RUNNING)->sum('current_qty');
    $canSettings = \App\Support\RoleAccess::allows(\App\Support\RoleAccess::ADMIN_ONLY);
@endphp

<div class="h-topbar-controls">
    <x-filament-panels::theme-switcher />
    <div class="h-locale-group">
        <a href="{{ route('locale.switch', 'en') }}"
           class="h-locale-btn {{ app()->getLocale() === 'en' ? 'active' : '' }}">
            EN
        </a>
        <a href="{{ route('locale.switch', 'bn') }}"
           class="h-locale-btn {{ app()->getLocale() === 'bn' ? 'active' : '' }}">
            বাংলা
        </a>
    </div>
    <a href="{{ $canSettings ? \App\Filament\Pages\FarmSettingsPage::getUrl() : \App\Filament\Pages\Dashboard::getUrl() }}"
       class="h-topbar-farm-pill"
       title="{{ $farm->farm_name }} ({{ $animalCount }} {{ __('Animals') }} · {{ number_format($birdCount) }} {{ __('Poultry') }})">
        <span class="h-topbar-farm-avatar">{{ $initials }}</span>
        <span class="h-topbar-farm-meta">
            <span class="h-topbar-farm-name">{{ $farm->farm_name }}</span>
            <span class="h-topbar-farm-sub">{{ $animalCount }} {{ __('Animals') }} · {{ number_format($birdCount) }} {{ __('Poultry') }}</span>
        </span>
    </a>
</div>
