<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AdjustmentLineRequest extends FormRequest
{
    public function authorize(): bool { return Gate::allows('manage-store'); }

    public function rules(): array
    {
        return ['product_id' => ['required', 'uuid'], 'quantity_m2' => ['required', 'string', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,4})?$/D'], 'unit_cost' => ['nullable', 'string', 'regex:/^(?:0|[1-9]\d{0,19})(?:\.\d{1,8})?$/D'], 'zero_cost_confirmed' => ['sometimes', 'boolean'], 'direction' => ['prohibited'], 'store_id' => ['prohibited']];
    }

    public function messages(): array
    {
        return ['product_id.required' => 'Vui lòng chọn sản phẩm.', 'product_id.uuid' => 'Sản phẩm không hợp lệ.', 'quantity_m2.required' => 'Vui lòng nhập số lượng m².', 'quantity_m2.regex' => 'Số lượng phải là số thập phân không âm, tối đa 16 chữ số nguyên và 4 chữ số lẻ, không có dấu phẩy.', 'unit_cost.regex' => 'Giá vốn phải là số không âm, tối đa 20 chữ số nguyên và 8 chữ số lẻ, không có dấu phẩy.', 'zero_cost_confirmed.boolean' => 'Xác nhận giá vốn 0 không hợp lệ.'];
    }
}
