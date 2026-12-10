<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $sale->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 20px; font-weight: bold; color: #059669; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 7px; text-align: left; }
        th { background: #f3f4f6; }
        .right { text-align: right; }
        .summary { width: 45%; margin-left: auto; margin-top: 14px; }
    </style>
</head>
<body>
    <div class="header">
        @if(file_exists(public_path('images/dairyfarm-logo.png')))
            <img src="{{ public_path('images/dairyfarm-logo.png') }}" alt="Logo" style="width:42px;height:42px;float:left;margin-right:10px;border-radius:6px;">
        @endif
        <div class="title">{{ $farm->farm_name }}</div>
        <div>{{ $farm->address }} {{ $farm->phone ? '| Phone: ' . $farm->phone : '' }}</div>
        <div style="clear:both;"></div>
    </div>

    <table style="border:none;">
        <tr>
            <td style="border:none; padding:0;">
                <strong>Invoice:</strong> {{ $sale->invoice_no }}<br>
                <strong>Date:</strong> {{ $sale->sale_date->format('d M Y') }}<br>
                <strong>Category:</strong> {{ ucfirst($sale->sale_category) }}
            </td>
            <td style="border:none; padding:0; text-align:right;">
                <strong>Customer:</strong> {{ $sale->customer?->name ?? 'Walk-in Customer' }}<br>
                @if($sale->customer?->phone)
                    <strong>Phone:</strong> {{ $sale->customer->phone }}<br>
                @endif
                <strong>Status:</strong> {{ strtoupper($sale->payment_status) }}
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Description</th>
                <th class="right">Qty</th>
                <th>Unit</th>
                <th class="right">Unit Price</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ number_format((float) $item->qty, 2) }}</td>
                    <td>{{ $item->unit }}</td>
                    <td class="right">Tk. {{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="right">Tk. {{ number_format((float) $item->total_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <th>Subtotal</th>
            <td class="right">Tk. {{ number_format((float) $sale->subtotal, 2) }}</td>
        </tr>
        <tr>
            <th>Discount</th>
            <td class="right">Tk. {{ number_format((float) $sale->discount, 2) }}</td>
        </tr>
        <tr>
            <th>Total</th>
            <td class="right"><strong>Tk. {{ number_format((float) $sale->total_amount, 2) }}</strong></td>
        </tr>
        <tr>
            <th>Paid</th>
            <td class="right">Tk. {{ number_format((float) $sale->paid_amount, 2) }}</td>
        </tr>
        <tr>
            <th>Due</th>
            <td class="right"><strong>Tk. {{ number_format((float) $sale->due_amount, 2) }}</strong></td>
        </tr>
    </table>
</body>
</html>
