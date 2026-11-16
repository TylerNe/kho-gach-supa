<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReceiptLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-purchase-draft');
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'uuid'],
            'quantity' => ['required', 'string', 'max:24', 'regex:/^(0|[1-9][0-9]*)(\.[0-9]{1,4})?$/'],
            'unit' => ['required', 'in:box,piece,m2'],
            'unit_price' => Gate::allows('manage-store') ? ['nullable', 'string', 'max:30', 'regex:/^(0|[1-9][0-9]*)(\.[0-9]{1,8})?$/D'] : ['prohibited'],
            'lot_color_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'unit_price.string' => 'Đơn giá phải là chuỗi số thô không có dấu phẩy.',
            'unit_price.max' => 'Đơn giá vượt quá giới hạn cho phép.',
            'unit_price.regex' => 'Đơn giá phải là số không âm, không có dấu phẩy và có tối đa 8 chữ số thập phân.',
            'unit_price.prohibited' => 'Bạn không được nhập đơn giá.',
        ];
    }
}
