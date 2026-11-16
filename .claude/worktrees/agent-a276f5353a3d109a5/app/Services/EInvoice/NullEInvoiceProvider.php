<?php

namespace App\Services\EInvoice;

use App\Models\EInvoice;
use App\Models\Sale;

class NullEInvoiceProvider implements EInvoiceProvider
{
    public function issueDraft(Sale $sale, EInvoice $einvoice): array
    {
        return [
            'success' => false,
            'message' => 'Chưa cấu hình nhà cung cấp hóa đơn điện tử.',
        ];
    }

    public function issueOfficial(Sale $sale, EInvoice $einvoice): array
    {
        return [
            'success' => false,
            'message' => 'Chưa cấu hình nhà cung cấp hóa đơn điện tử.',
        ];
    }

    public function cancel(EInvoice $einvoice, string $reason): array
    {
        return [
            'success' => false,
            'message' => 'Chưa cấu hình nhà cung cấp hóa đơn điện tử.',
        ];
    }

    public function getStatus(EInvoice $einvoice): array
    {
        return [
            'success' => false,
            'message' => 'Chưa cấu hình nhà cung cấp hóa đơn điện tử.',
        ];
    }
}
