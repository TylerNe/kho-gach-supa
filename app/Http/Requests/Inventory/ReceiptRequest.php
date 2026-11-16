<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-purchase-draft');
    }

    public function rules(): array
    {
        return ['supplier_id' => ['required', 'uuid'], 'receipt_date' => ['required', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:5000']];
    }
}
