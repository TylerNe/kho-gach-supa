<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && Gate::allows('access-store', $this->user()->store_id) && Gate::allows('manage-store');
    }

    public function rules(): array
    {
        return ['image' => ['bail', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']];
    }

    public function messages(): array
    {
        $file = $this->file('image');
        $uploadError = $file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile ? $file->getError() : null;

        return [
            'image.required' => 'Vui lòng chọn ảnh để tải lên. Giới hạn 5 MB (5.242.880 byte).',
            'image.uploaded' => $uploadError === UPLOAD_ERR_INI_SIZE
                ? 'Không thể tải ảnh: tệp vượt giới hạn upload_max_filesize của PHP. Ảnh tối đa 5 MB (5.242.880 byte); hãy kiểm tra php.ini.'
                : 'Không thể tải ảnh lên do lỗi tải tệp. Ảnh tối đa 5 MB (5.242.880 byte); vui lòng thử lại.',
            'image.image' => 'Ảnh không đúng định dạng. Chỉ chấp nhận JPEG, PNG hoặc WebP; tối đa 5 MB (5.242.880 byte).',
            'image.mimes' => 'Ảnh không đúng định dạng. Chỉ chấp nhận JPEG, PNG hoặc WebP; tối đa 5 MB (5.242.880 byte).',
            'image.max' => 'Ảnh vượt quá giới hạn 5 MB (5.242.880 byte).',
        ];
    }
}
