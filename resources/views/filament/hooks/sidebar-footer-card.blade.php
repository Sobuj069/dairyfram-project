@php
    $user = filament()->auth()->user();
    $animals = \App\Models\Animal::living()->count();
    $birds = (int) \App\Models\Batch::where('status', \App\Models\Batch::STATUS_RUNNING)->sum('current_qty');
    $dayOfMonth = (int) now()->format('j');
    $daysInMonth = (int) now()->daysInMonth;
    $filledSegments = max(1, min(5, (int) ceil(($dayOfMonth / max(1, $daysInMonth)) * 5)));
    $nowLoc = now()->locale(app()->getLocale());

    $sidebarFarmsQuery = \App\Models\Farm::query()->where('is_active', true)->orderBy('id');
    if ($user instanceof \App\Models\User && ! $user->isAdmin()) {
        $assignedIds = $user->farms()->pluck('farms.id');
        if ($assignedIds->isNotEmpty()) {
            $sidebarFarmsQuery->whereIn('id', $assignedIds);
        }
    }
    $sidebarFarms = $sidebarFarmsQuery->get();
    $sidebarFarmId = \App\Support\FarmContext::selectedFarmId();
@endphp

<div class="h-close-card-wrap" x-show="$store.sidebar.isOpen">
    <div class="h-close-card">
        <div class="h-close-kicker">{{ mb_strtoupper($nowLoc->translatedFormat('M')) }} · {{ __('FARM') }}</div>
        <div class="h-close-row">
            <span class="h-close-date">{{ $nowLoc->translatedFormat('M d') }}</span>
            <span class="h-close-count">{{ $animals }} + {{ number_format($birds) }}</span>
        </div>
        <div class="h-close-bar">
            @for($i = 1; $i <= 5; $i++)
                <span class="h-close-seg {{ $i < $filledSegments ? 'done' : ($i === $filledSegments ? 'cur' : '') }}"></span>
            @endfor
        </div>
    </div>

    @if ($sidebarFarms->count() > 1)
        <div style="margin-top:8px">
            <select aria-label="{{ __('Farms') }}"
                    onchange="if (this.value) { window.location.href = this.value; }"
                    style="width:100%;padding:7px 9px;border-radius:8px;background:rgba(255,255,255,0.08);border:1px solid rgba(238,243,240,0.18);color:#eef3f0;font-size:12px">
                @if ($user?->isAdmin() || $sidebarFarms->count() > 1)
                    <option value="{{ route('farm.switch', 'all') }}" @selected($sidebarFarmId === null) style="color:#1a1d1b">
                        {{ __('All Farms') }}
                    </option>
                @endif
                @foreach ($sidebarFarms as $farmOption)
                    <option value="{{ route('farm.switch', $farmOption->id) }}" @selected($sidebarFarmId === $farmOption->id) style="color:#1a1d1b">
                        {{ $farmOption->name }} ({{ $farmOption->code }})
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    @if ($user)
        <div class="h-sidebar-user-row">
            <div class="h-sidebar-user-meta">
                <span class="h-sidebar-user-name">{{ $user->name }}</span>
                <span class="h-sidebar-user-email">{{ $user->email }}</span>
            </div>
            <form method="POST" action="{{ filament()->getLogoutUrl() }}">
                @csrf
                <button type="submit" class="h-sidebar-logout-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    <span>{{ __('Sign out') }}</span>
                </button>
            </form>
        </div>
    @endif
</div>
