<?php

namespace App\Services\EInvoice;

use App\Models\EInvoice;
use App\Models\Sale;

interface EInvoiceProvider
{
    public function issueDraft(Sale $sale, EInvoice $einvoice): array;
    public function issueOfficial(Sale $sale, EInvoice $einvoice): array;
    public function cancel(EInvoice $einvoice, string $reason): array;
    public function getStatus(EInvoice $einvoice): array;
}
