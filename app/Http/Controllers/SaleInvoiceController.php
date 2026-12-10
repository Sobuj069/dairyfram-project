<?php

namespace App\Http\Controllers;

use App\Models\FarmSetting;
use App\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class SaleInvoiceController extends Controller
{
    public function __invoke(Sale $sale): Response
    {
        $sale->load(['customer', 'items', 'account']);
        $farm = FarmSetting::current();

        $pdf = Pdf::loadView('pdf.sale-invoice', [
            'sale' => $sale,
            'farm' => $farm,
        ]);

        return $pdf->stream("{$sale->invoice_no}.pdf");
    }
}
