<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class InventoryActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-store');
    }

    public function rules(): array
    {
        return ['idempotency_key' => ['required', 'string', 'max:128', 'regex:/\S/'], 'reason' => [$this->routeIs('inventory.receipts.cancel') ? 'required' : 'nullable', 'string', 'max:5000']];
    }
}
