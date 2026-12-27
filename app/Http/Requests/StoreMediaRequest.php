<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'        => 'required|string|max:255|unique:media,title',
            'type'         => 'required|string|max:50',
            'genre'        => 'required|string|max:100',
            'release_year' => 'required|integer|min:1900|max:' . (date('Y') + 5),
            'rating'       => 'required|numeric|between:0,10',
            'creator'      => 'nullable|string|max:255',
            'status'       => 'nullable|string|max:50',
            'thumbnail'    => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'        => 'Judul media wajib diisi.',
            'title.string'          => 'Judul media harus berupa teks.',
            'title.max'             => 'Judul media tidak boleh melebihi 255 karakter.',
            'title.unique'          => 'Judul media sudah terdaftar di sistem.',
            'type.required'         => 'Jenis media wajib diisi.',
            'genre.required'        => 'Genre media wajib diisi.',
            'release_year.required' => 'Tahun rilis wajib diisi.',
            'release_year.integer'  => 'Tahun rilis harus berupa angka tahun.',
            'release_year.min'      => 'Tahun rilis minimal adalah tahun 1900.',
            'rating.required'       => 'Rating media wajib diisi.',
            'rating.numeric'        => 'Rating harus berupa angka desimal.',
            'rating.between'        => 'Rating harus berada di antara rentang 0.0 sampai 10.0.',
            'thumbnail.file'        => 'Thumbnail harus berupa file yang valid.',
            'thumbnail.image'       => 'File thumbnail harus berupa gambar.',
            'thumbnail.mimes'       => 'Format thumbnail harus berupa jpg, jpeg, png, atau webp.',
            'thumbnail.max'         => 'Ukuran file thumbnail maksimal adalah 2MB (2048 KB).',
        ];
    }
}
