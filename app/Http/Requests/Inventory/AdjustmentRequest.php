<?php

namespace App\Http\Requests\Inventory;

use App\Services\Inventory\Adjustments;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdjustmentRequest extends FormRequest
{
    public function authorize(): bool { return Gate::allows('manage-store'); }

    public function rules(): array
    {
        return ['adjustment_type' => ['required', Rule::in(array_keys(Adjustments::TYPES))], 'reason' => ['required', 'string', 'max:5000', 'regex:/\S/u'], 'count_id' => ['prohibited'], 'store_id' => ['prohibited']];
    }

    public function messages(): array
    {
        return ['adjustment_type.required' => 'Vui lòng chọn loại điều chỉnh.', 'adjustment_type.in' => 'Loại điều chỉnh không hợp lệ.', 'reason.required' => 'Vui lòng nhập lý do.', 'reason.regex' => 'Lý do không được chỉ có khoảng trắng.', 'reason.max' => 'Lý do tối đa 5.000 ký tự.'];
    }
}
