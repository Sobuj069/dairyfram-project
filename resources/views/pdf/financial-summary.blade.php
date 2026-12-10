<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Summary</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; color: #059669; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; }
        th { background: #f3f4f6; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>{{ $farm->farm_name }} — Financial Summary</h1>
    <p>Period: {{ $summary['from'] }} to {{ $summary['to'] }}</p>

    <table>
        <tr>
            <th>Total Billed Sales</th>
            <td class="right">Tk. {{ number_format($summary['totalBilledSales'], 2) }}</td>
            <th>Total Costs</th>
            <td class="right">Tk. {{ number_format($summary['totalCosts'], 2) }}</td>
        </tr>
        <tr>
            <th>Net Accrual Profit</th>
            <td class="right"><strong>Tk. {{ number_format($summary['netAccrualProfit'], 2) }}</strong></td>
            <th>Net Cashflow (IN - OUT)</th>
            <td class="right">Tk. {{ number_format($summary['netCashflow'], 2) }}</td>
        </tr>
        <tr>
            <th>Customer Receivables</th>
            <td class="right">Tk. {{ number_format($summary['totalReceivable'], 2) }}</td>
            <th>Supplier Payables</th>
            <td class="right">Tk. {{ number_format($summary['totalPayable'], 2) }}</td>
        </tr>
    </table>

    <h3>Animal Type Comparison</h3>
    <table>
        <thead>
            <tr>
                <th>Type</th>
                <th class="right">Costs</th>
                <th class="right">Milk/Egg Value</th>
                <th class="right">Sales</th>
                <th class="right">Net Margin</th>
            </tr>
        </thead>
        <tbody>
            @foreach($summary['typeBreakdown'] as $tb)
                <tr>
                    <td>{{ $tb['name'] }}</td>
                    <td class="right">Tk. {{ number_format($tb['cost'], 2) }}</td>
                    <td class="right">Tk. {{ number_format($tb['production_value'], 2) }}</td>
                    <td class="right">Tk. {{ number_format($tb['direct_sales'], 2) }}</td>
                    <td class="right">Tk. {{ number_format($tb['net'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
