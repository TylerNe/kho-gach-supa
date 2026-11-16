<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AdjustmentActionRequest extends FormRequest
{
    public function authorize(): bool { return Gate::allows('manage-store'); }

    public function rules(): array
    {
        return $this->routeIs('inventory.adjustments.confirm')
            ? ['idempotency_key' => ['required', 'string', 'max:128', 'regex:/\S/'], 'baseline' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D']]
            : ['idempotency_key' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'], 'reason' => ['required', 'string', 'max:5000', 'regex:/\S/u']];
    }

    public function messages(): array
    {
        return ['idempotency_key.required' => 'Thiếu mã thao tác. Vui lòng tải lại phiếu.', 'baseline.required' => 'Thiếu phiên bản phiếu. Vui lòng tải lại.', 'baseline.regex' => 'Phiên bản phiếu không hợp lệ. Vui lòng tải lại.', 'reason.required' => 'Vui lòng nhập lý do hủy.', 'reason.regex' => 'Lý do không được chỉ có khoảng trắng.', 'reason.max' => 'Lý do tối đa 5.000 ký tự.'];
    }
}
