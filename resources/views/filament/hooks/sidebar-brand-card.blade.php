@php
    $farm = \App\Models\FarmSetting::current();
    $initials = collect(explode(' ', trim($farm->farm_name)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'DF';
@endphp

<div class="mb-3 rounded-xl border border-[#eef3f0]/15 bg-white/[0.06] p-3">
    <div class="flex items-center gap-3">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-xs font-bold text-[#eef3f0]">
            {{ $initials }}
        </div>
        <div class="min-w-0 flex-1">
            <div class="truncate text-sm font-semibold text-[#eef3f0]">{{ $farm->farm_name }}</div>
            <div class="truncate text-[11px] text-[#eef3f0]/65">
                {{ __('Cow') }} · {{ __('Goat') }} · {{ __('Broiler') }} · {{ __('Duck') }}
            </div>
        </div>
    </div>
</div>
