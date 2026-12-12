<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('QR Tag Sheet') }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f3f5f4; margin: 0; padding: 20px; color: #16332c; }
        .toolbar { max-width: 960px; margin: 0 auto 16px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; background: #fff; padding: 12px 16px; border-radius: 10px; border: 1px solid #d5e2db; }
        .btn { background: #285446; color: #fff; border: 0; border-radius: 6px; padding: 8px 14px; font-size: 13px; cursor: pointer; text-decoration: none; }
        .btn-sec { background: #e6efea; color: #16332c; }
        .grid { max-width: 960px; margin: 0 auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
        .card { background: #fff; border: 1.5px solid #285446; border-radius: 10px; padding: 12px; text-align: center; page-break-inside: avoid; }
        .tag { font-size: 18px; font-weight: 800; margin-top: 4px; }
        .meta { font-size: 11px; color: #475569; margin-bottom: 8px; }
        .qr { width: 140px; height: 140px; }
        @media (max-width: 720px) { .grid { grid-template-columns: repeat(2, 1fr); } }
        @media print { .toolbar { display: none; } body { background: #fff; padding: 8px; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <form method="get" style="display:flex;gap:8px;align-items:center">
            <a href="{{ \App\Filament\Resources\Animals\AnimalResource::getUrl('index') }}" class="btn btn-sec">{{ __('Back') }}</a>
            <select name="shed_id" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #cbd5e1;border-radius:6px">
                <option value="">{{ __('All Sheds') }}</option>
                @foreach($sheds as $shed)
                    <option value="{{ $shed->id }}" @selected($selectedShedId === $shed->id)>{{ $shed->name }}</option>
                @endforeach
            </select>
        </form>
        <button type="button" onclick="window.print()" class="btn">{{ __('Print QR Sheet') }}</button>
    </div>

    <div class="grid">
        @forelse($items as $item)
            <div class="card">
                <div style="font-size:10px;color:#5b8a7a;font-weight:700;text-transform:uppercase">
                    {{ $item['animal']->farm?->name ?? \App\Models\FarmSetting::current()->farm_name }}
                </div>
                <div class="tag">{{ $item['animal']->tag_no }}</div>
                <div class="meta">
                    {{ $item['animal']->name ?: $item['animal']->animalType?->name }}
                    @if($item['animal']->shed)
                        · {{ $item['animal']->shed->name }}
                    @endif
                </div>
                <img src="{{ $item['qrUri'] }}" alt="{{ $item['animal']->tag_no }}" class="qr" />
            </div>
        @empty
            <div style="grid-column: 1 / -1; text-align:center; padding: 36px; background: #fff; border-radius: 10px;">
                {{ __('No animal records found.') }}
            </div>
        @endforelse
    </div>
</body>
</html>
