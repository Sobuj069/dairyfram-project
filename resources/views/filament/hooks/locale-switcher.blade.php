@php
    $user = auth()->user();
    $farmsQuery = \App\Models\Farm::query()->where('is_active', true)->orderBy('id');
    if ($user instanceof \App\Models\User && ! $user->isAdmin()) {
        $assignedIds = $user->farms()->pluck('farms.id');
        if ($assignedIds->isNotEmpty()) {
            $farmsQuery->whereIn('id', $assignedIds);
        }
    }
    $farms = $farmsQuery->get();
    $selectedFarmId = \App\Support\FarmContext::selectedFarmId();
    $activeFarm = $selectedFarmId ? $farms->firstWhere('id', $selectedFarmId) : null;
    $farmLabel = $activeFarm?->name ?? ($farms->count() > 1 ? __('All Farms') : (\App\Models\FarmSetting::current()->farm_name));
    $initials = collect(explode(' ', trim($farmLabel)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'DF';
    $animalCount = \App\Models\Animal::living()->count();
    $birdCount = (int) \App\Models\Batch::where('status', \App\Models\Batch::STATUS_RUNNING)->sum('current_qty');
    $canFarms = \App\Support\RoleAccess::allows(\App\Support\RoleAccess::ADMIN_ONLY);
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

    <div x-data="{ open: false }" style="position:relative">
        <button type="button"
                x-on:click="open = !open"
                class="h-topbar-farm-pill"
                style="cursor:pointer;border:1px solid var(--h-line);background:transparent"
                title="{{ $farmLabel }} ({{ $animalCount }} {{ __('Animals') }} · {{ number_format($birdCount) }} {{ __('Poultry') }})">
            <span class="h-topbar-farm-avatar">{{ $initials }}</span>
            <span class="h-topbar-farm-meta">
                <span class="h-topbar-farm-name">{{ $farmLabel }}</span>
                <span class="h-topbar-farm-sub">{{ $animalCount }} {{ __('Animals') }} · {{ number_format($birdCount) }} {{ __('Poultry') }}</span>
            </span>
        </button>

        <div x-show="open" x-cloak x-on:click.outside="open = false"
             style="position:absolute;right:0;top:110%;z-index:60;min-width:210px;background:var(--h-surface,#fff);border:1px solid var(--h-line,#d5e2db);border-radius:10px;box-shadow:0 10px 24px rgba(0,0,0,0.12);padding:6px">
            @if ($user?->isAdmin() || $farms->count() > 1)
                <a href="{{ route('farm.switch', 'all') }}"
                   style="display:flex;justify-content:space-between;padding:7px 10px;border-radius:7px;font-size:13px;text-decoration:none;{{ $selectedFarmId === null ? 'background:#e6efea;color:#1d4338;font-weight:700' : 'color:inherit' }}">
                    <span>{{ __('All Farms') }}</span>
                </a>
            @endif
            @foreach ($farms as $farmOption)
                <a href="{{ route('farm.switch', $farmOption->id) }}"
                   style="display:flex;justify-content:space-between;padding:7px 10px;border-radius:7px;font-size:13px;text-decoration:none;{{ $selectedFarmId === $farmOption->id ? 'background:#e6efea;color:#1d4338;font-weight:700' : 'color:inherit' }}">
                    <span>{{ $farmOption->name }}</span>
                    <span style="opacity:0.6;font-size:11px">{{ $farmOption->code }}</span>
                </a>
            @endforeach
            @if ($canFarms)
                <div style="border-top:1px solid var(--h-line,#d5e2db);margin-top:4px;padding-top:4px">
                    <a href="{{ \App\Filament\Resources\Farms\FarmResource::getUrl() }}"
                       style="display:block;padding:7px 10px;border-radius:7px;font-size:12px;color:#285446;font-weight:600;text-decoration:none">
                        {{ __('Manage Farms') }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
