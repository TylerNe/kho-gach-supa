<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class HistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-purchase-draft');
    }

    public function rules(): array
    {
        return ['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'type' => ['nullable', 'in:purchase_in,purchase_reversal,adjustment_in,adjustment_out']];
    }
}
