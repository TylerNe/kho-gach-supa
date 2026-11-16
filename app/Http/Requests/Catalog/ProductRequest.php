<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && Gate::allows('access-store', $this->user()->store_id) && Gate::allows('manage-store');
    }

    public function rules(): array
    {
        $store = $this->user()->store_id;
        $id = $this->route('product');
        $decimal = fn (int $whole, int $fraction) => ['required', 'regex:/^\d{1,'.$whole.'}(?:\.\d{1,'.$fraction.'})?$/'];

        return [
            'sku' => ['required', 'string', 'max:255', Rule::unique('products', 'sku')->where('store_id', $store)->ignore($id)],
            'barcode' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'product_group_id' => ['nullable', 'uuid', Rule::exists('product_groups', 'id')->where('store_id', $store)],
            'brand_id' => ['nullable', 'uuid', Rule::exists('brands', 'id')->where('store_id', $store)],
            'size' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:255'],
            'surface' => ['nullable', 'string', 'max:255'],
            'material' => ['nullable', 'string', 'max:255'],
            'origin' => ['nullable', 'string', 'max:255'],
            'square_meters_per_piece' => [...$decimal(10, 8), 'numeric', 'gt:0'],
            'pieces_per_box' => [...$decimal(14, 4), 'numeric', 'gt:0'],
            'sale_price' => ['required', 'string', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/D'],
            'minimum_stock' => [...$decimal(10, 8), 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['required', 'boolean'],
            'square_meters_per_box' => ['prohibited'],
            'stock' => ['prohibited'],
            'cost_price' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'sale_price.required' => 'Vui lòng nhập giá bán.',
            'sale_price.string' => 'Giá bán phải là chuỗi số thô không có dấu phẩy.',
            'sale_price.regex' => 'Giá bán phải là số không âm, không có dấu phẩy và có tối đa 2 chữ số thập phân.',
        ];
    }
}
