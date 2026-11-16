<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CatalogNameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && Gate::allows('access-store', $this->user()->store_id) && Gate::allows('manage-store');
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên.',
            'name.string' => 'Tên phải là văn bản.',
            'name.max' => 'Tên không được vượt quá 255 ký tự.',
        ];
    }
}
