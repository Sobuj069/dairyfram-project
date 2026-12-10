@php
    $animals = \App\Models\Animal::living()->count();
    $birds = (int) \App\Models\Batch::where('status', \App\Models\Batch::STATUS_RUNNING)->sum('current_qty');
    $dayOfMonth = (int) now()->format('j');
    $daysInMonth = (int) now()->daysInMonth;
    $filledSegments = max(1, min(5, (int) ceil(($dayOfMonth / max(1, $daysInMonth)) * 5)));
    $nowLoc = now()->locale(app()->getLocale());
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
</div>
