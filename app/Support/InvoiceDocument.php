<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Payment;
use Dompdf\Dompdf;
use Dompdf\Options;

class InvoiceDocument
{
    public static function filename(Invoice $invoice): string
    {
        return $invoice->invoice_number.'.pdf';
    }

    public static function render(Invoice $invoice, ?Payment $payment = null): string
    {
        $invoice->loadMissing(['customer.billingAddresses', 'order.items']);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('orders.invoice', [
            'invoice' => $invoice,
            'payment' => $payment,
        ])->render());
        $pdf->setPaper('A4');
        $pdf->render();

        return $pdf->output();
    }
}
