<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadMediaThumbnailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'thumbnail' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'thumbnail.required' => 'File thumbnail wajib diunggah.',
            'thumbnail.file'     => 'Thumbnail harus berupa file yang valid.',
            'thumbnail.image'    => 'File thumbnail harus berupa gambar.',
            'thumbnail.mimes'    => 'Format thumbnail harus berupa jpg, jpeg, png, atau webp.',
            'thumbnail.max'      => 'Ukuran file thumbnail maksimal adalah 2MB (2048 KB).',
        ];
    }
}
