<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreFacilityRequest extends FormRequest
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
            'description' => ['nullable', 'array'],
            'description.id' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:100'],
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.id.required' => 'Nama fasilitas wajib diisi.',
            'title.id.max' => 'Nama fasilitas maksimal 255 karakter.',
            'description.id.max' => 'Deskripsi fasilitas maksimal 2000 karakter.',
            'image.required' => 'Gambar fasilitas wajib diunggah.',
            'image.image' => 'File harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, GIF, atau WEBP.',
            'image.max' => 'Ukuran gambar fasilitas maksimal 10 MB.',
        ];
    }
}
