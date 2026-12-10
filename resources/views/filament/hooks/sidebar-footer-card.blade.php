@php
    $animals = \App\Models\Animal::living()->count();
    $birds = (int) \App\Models\Batch::where('status', \App\Models\Batch::STATUS_RUNNING)->sum('current_qty');
    $dayOfMonth = (int) now()->format('j');
    $daysInMonth = (int) now()->daysInMonth;
    $filledSegments = max(1, min(5, (int) ceil(($dayOfMonth / max(1, $daysInMonth)) * 5)));
@endphp

<div class="mx-3 mb-3 rounded-xl border border-[#eef3f0]/15 bg-[#081411]/35 p-3.5 text-[#eef3f0]">
    <div class="font-mono text-[10px] uppercase tracking-[0.12em] text-[#eef3f0]/55">
        {{ strtoupper(now()->format('M')) }} · {{ __('FARM') }}
    </div>
    <div class="mt-1 flex items-baseline justify-between">
        <span class="text-2xl font-light tracking-tight">{{ now()->format('M d') }}</span>
        <span class="text-[11px] text-[#eef3f0]/65">{{ $animals }} + {{ number_format($birds) }}</span>
    </div>
    <div class="mt-2.5 grid grid-cols-5 gap-1">
        @for($i = 1; $i <= 5; $i++)
            <span class="h-1 rounded-sm {{ $i < $filledSegments ? 'bg-[#f2f5f3]' : ($i === $filledSegments ? 'bg-[#e0705f]' : 'bg-white/20') }}"></span>
        @endfor
    </div>
</div>
