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
    <button
        type="button"
        class="h-theme-toggle-btn"
        x-data="{
            isDark() {
                return ($store.theme === 'dark') || document.documentElement.classList.contains('dark');
            },
            toggle() {
                const next = this.isDark() ? 'light' : 'dark';
                localStorage.setItem('filament:theme:mode', next);
                document.documentElement.classList.toggle('dark', next === 'dark');
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: next }));
            }
        }"
        x-on:click="toggle()"
        title="{{ __('Toggle theme') }}"
        aria-label="{{ __('Toggle theme') }}"
    >
        <svg x-show="isDark()" x-cloak xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
        </svg>
        <svg x-show="!isDark()" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
        </svg>
    </button>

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

    <div x-data="{ open: false }" class="h-topbar-farm-wrap" style="position:relative">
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
