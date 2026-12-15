<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreExtracurricularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'array'],
            'name.id' => ['required', 'string', 'max:255'],
            'description' => ['required', 'array'],
            'description.id' => ['required', 'string', 'max:3000'],
            'icon' => ['nullable', 'string', 'max:100'],
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.id.required' => 'Nama ekstrakurikuler wajib diisi.',
            'name.id.max' => 'Nama ekstrakurikuler maksimal 255 karakter.',
            'description.id.required' => 'Deskripsi ekstrakurikuler wajib diisi.',
            'description.id.max' => 'Deskripsi ekstrakurikuler maksimal 3000 karakter.',
            'image.required' => 'Foto dokumentasi ekstrakurikuler wajib diunggah.',
            'image.image' => 'File harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, GIF, atau WEBP.',
            'image.max' => 'Ukuran foto ekstrakurikuler maksimal 10 MB.',
        ];
    }
}
