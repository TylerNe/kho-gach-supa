<?php

namespace App\Services;

use App\Models\EInvoice;
use App\Models\Sale;
use App\Services\EInvoice\EInvoiceProvider;
use App\Services\EInvoice\NullEInvoiceProvider;
use Illuminate\Support\Facades\DB;

class EInvoiceService
{
    protected EInvoiceProvider $provider;

    public function __construct()
    {
        $providerName = config('einvoice.provider', 'none');
        
        $this->provider = match ($providerName) {
            'none' => new NullEInvoiceProvider(),
            default => new NullEInvoiceProvider(),
        };
    }

    public function createPending(Sale $sale, int $userId): EInvoice
    {
        return DB::transaction(function () use ($sale, $userId) {
            $idempotencyKey = 'sale-'.$sale->id.'-'.now()->timestamp;

            return EInvoice::create([
                'sale_id' => $sale->id,
                'provider' => config('einvoice.provider', 'none'),
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
                'payload_hash' => $this->generatePayloadHash($sale),
                'attempts' => 0,
                'created_by' => $userId,
            ]);
        });
    }

    public function issue(EInvoice $einvoice): array
    {
        if (! $einvoice->canRetry()) {
            return ['success' => false, 'message' => 'Không thể phát hành hóa đơn này.'];
        }

        $einvoice->status = 'submitting';
        $einvoice->attempts += 1;
        $einvoice->last_attempt_at = now();
        $einvoice->save();

        try {
            $result = $this->provider->issueOfficial($einvoice->sale, $einvoice);

            if ($result['success'] ?? false) {
                $einvoice->status = 'issued';
                $einvoice->invoice_number = $result['invoice_number'] ?? null;
                $einvoice->invoice_series = $result['invoice_series'] ?? null;
                $einvoice->invoice_date = $result['invoice_date'] ?? now();
                $einvoice->lookup_code = $result['lookup_code'] ?? null;
                $einvoice->pdf_url = $result['pdf_url'] ?? null;
                $einvoice->xml_url = $result['xml_url'] ?? null;
                $einvoice->issued_at = now();
                $einvoice->response_meta = $result;
                $einvoice->last_error = null;
            } else {
                $einvoice->status = 'failed';
                $einvoice->last_error = $result['message'] ?? 'Lỗi không xác định';
                $einvoice->response_meta = $result;
            }

            $einvoice->save();

            return $result;
        } catch (\Exception $e) {
            $einvoice->status = 'failed';
            $einvoice->last_error = $e->getMessage();
            $einvoice->save();

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    protected function generatePayloadHash(Sale $sale): string
    {
        $data = [
            'sale_id' => $sale->id,
            'code' => $sale->code,
            'grand_total' => $sale->grand_total,
            'items_count' => $sale->items->count(),
        ];

        return hash('sha256', json_encode($data));
    }
}
