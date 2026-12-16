<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePpdbSettingRequest extends FormRequest
{
    public const RESERVED_SLUGS = [
        'admin',
        'login',
        'logout',
        'register',
        'password',
        'forgot-password',
        'reset-password',
        'email',
        'profil',
        'program',
        'galeri',
        'agenda',
        'fasilitas',
        'ekstrakurikuler',
        'kontak',
        'berita',
        'unduhan',
        'halaman',
        'contact',
        'locale',
        'api',
        'storage',
        'sitemap.xml',
        'robots.txt',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('ppdb_slug')) {
            $this->merge([
                'ppdb_slug' => strtolower(trim((string) $this->input('ppdb_slug'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'ppdb_active' => ['nullable', 'boolean'],
            'ppdb_title' => ['nullable', 'string', 'max:255'],
            'ppdb_year' => ['nullable', 'string', 'max:255'],
            'ppdb_description' => ['nullable', 'string', 'max:2000'],
            'ppdb_slug' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9\-]+$/',
                Rule::notIn(self::RESERVED_SLUGS),
            ],
            'ppdb_button_text' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'ppdb_slug.required' => 'URL PPDB (Slug) wajib diisi.',
            'ppdb_slug.regex' => 'URL PPDB hanya boleh berisi huruf kecil, angka, dan tanda strip (-).',
            'ppdb_slug.not_in' => 'URL PPDB tidak boleh menggunakan nama halaman sistem (seperti admin, login, berita, profil, dll).',
        ];
    }
}
