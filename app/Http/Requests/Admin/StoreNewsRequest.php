<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreNewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'array'],
            'title.id' => ['required', 'string', 'max:255'],
            'content' => ['required', 'array'],
            'content.id' => ['required', 'string'],
            'date' => ['required', 'date'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.id.required' => 'Judul berita wajib diisi.',
            'title.id.max' => 'Judul berita maksimal 255 karakter.',
            'content.id.required' => 'Konten berita wajib diisi.',
            'date.required' => 'Tanggal berita wajib diisi.',
            'date.date' => 'Format tanggal tidak valid.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'image.image' => 'Thumbnail harus berupa file gambar yang valid.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, GIF, atau WEBP.',
            'image.max' => 'Ukuran thumbnail berita maksimal 10 MB.',
        ];
    }
}
