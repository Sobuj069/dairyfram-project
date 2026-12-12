<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $animal->tag_no }} — {{ __('QR Tag') }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f3f5f4; margin: 0; padding: 24px; color: #16332c; }
        .actions { max-width: 380px; margin: 0 auto 14px; display: flex; justify-content: space-between; gap: 8px; }
        .btn { background: #285446; color: #fff; border: 0; border-radius: 6px; padding: 8px 14px; font-size: 13px; cursor: pointer; text-decoration: none; }
        .btn-sec { background: #e6efea; color: #16332c; }
        .card { max-width: 380px; margin: 0 auto; background: #fff; border: 2px solid #285446; border-radius: 12px; padding: 20px; text-align: center; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
        .farm { font-size: 12px; letter-spacing: 0.08em; text-transform: uppercase; color: #5b8a7a; font-weight: 700; }
        .tag { font-size: 26px; font-weight: 800; color: #16332c; margin: 6px 0 2px; }
        .sub { font-size: 14px; color: #475569; margin-bottom: 14px; }
        .qr { width: 210px; height: 210px; display: inline-block; border: 1px solid #d5e2db; border-radius: 8px; padding: 6px; background: #fff; }
        .meta { margin-top: 14px; text-align: left; font-size: 12px; border-top: 1px dashed #cbd5e1; padding-top: 10px; display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
        .url { margin-top: 10px; font-size: 10px; color: #64748b; word-break: break-all; }
        @media print { .actions { display: none; } body { background: #fff; padding: 0; } .card { box-shadow: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ \App\Filament\Resources\Animals\AnimalResource::getUrl('view', ['record' => $animal]) }}" class="btn btn-sec">{{ __('Back') }}</a>
        <button type="button" onclick="window.print()" class="btn">{{ __('Print QR Tag') }}</button>
    </div>

    <div class="card">
        <div class="farm">{{ $animal->farm?->name ?? \App\Models\FarmSetting::current()->farm_name }}</div>
        <div class="tag">{{ $animal->tag_no }}</div>
        <div class="sub">{{ $animal->name ?: $animal->animalType?->name }}</div>
        <img src="{{ $qrUri }}" alt="{{ $animal->tag_no }}" class="qr" />
        <div class="meta">
            <div><strong>{{ __('Type') }}:</strong> {{ $animal->animalType?->name ?? '-' }}</div>
            <div><strong>{{ __('Breed') }}:</strong> {{ $animal->breed?->name ?? '-' }}</div>
            <div><strong>{{ __('Shed') }}:</strong> {{ $animal->shed?->name ?? '-' }}</div>
            <div><strong>{{ __('Gender') }}:</strong> {{ __(ucfirst($animal->gender)) }}</div>
        </div>
        <div class="url">{{ $scanUrl }}</div>
    </div>
</body>
</html>
