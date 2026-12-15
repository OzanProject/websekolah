<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProgramRequest extends FormRequest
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
            'description' => ['required', 'array'],
            'description.id' => ['required', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.id.required' => 'Judul program wajib diisi.',
            'title.id.max' => 'Judul program maksimal 255 karakter.',
            'description.id.required' => 'Deskripsi program wajib diisi.',
            'description.id.max' => 'Deskripsi program maksimal 2000 karakter.',
        ];
    }
}
