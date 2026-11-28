<?php

/** PDF del panel: cotización y constancia de pago o reembolso (se abren en el navegador). */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\PaymentMovement;
use App\Models\QuoteRequest;
use App\Services\DocumentService;
use App\Services\PdfService;
use Illuminate\Http\Response;

class DocumentController extends Controller
{
    public function __construct(private DocumentService $documents) {}

    /** PDF de una cotización. */
    public function quote(QuoteRequest $quote): Response
    {
        ['file' => $file, 'fileName' => $name] = $this->documents->quote($quote);

        return PdfService::response($file, $name);
    }

    /** Constancia de un pago o reembolso (también de los anulados, con sello). */
    public function receipt(PaymentMovement $payment): Response
    {
        ['file' => $file, 'fileName' => $name] = $this->documents->receipt($payment);

        return PdfService::response($file, $name);
    }
}
