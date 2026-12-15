<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        // Auto-extract src URL if admin pastes full <iframe> embed code from Google Maps
        if ($this->filled('contact_map')) {
            $rawMap = trim((string) $this->input('contact_map'));
            if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $rawMap, $matches)) {
                $rawMap = trim($matches[1]);
            }
            $merged['contact_map'] = $rawMap;
        }

        // Auto-normalize Indonesian WhatsApp number (08xx / +62 8xx -> 628xx)
        if ($this->filled('contact_whatsapp')) {
            $digits = preg_replace('/[^0-9]/', '', (string) $this->input('contact_whatsapp'));
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            }
            $merged['contact_whatsapp'] = $digits;
        }

        if (!empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        return [
            'visi' => ['required', 'array'],
            'visi.id' => ['required', 'string'],
            'misi' => ['nullable', 'array'],
            'misi.id' => ['nullable', 'array'],
            'misi.id.*' => ['nullable', 'string'],
            'stat_student' => ['required', 'integer', 'min:0'],
            'stat_teacher' => ['required', 'integer', 'min:0'],
            'stat_class' => ['required', 'integer', 'min:0'],
            'stat_achievement' => ['required', 'integer', 'min:0'],

            'kepsek_name' => ['nullable', 'string', 'max:255'],
            'kepsek_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
            'sambutan_content' => ['nullable', 'array'],
            'sambutan_content.id' => ['nullable', 'string'],

            'contact_address' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_hours' => ['nullable', 'string', 'max:255'],
            'contact_map' => [
                'nullable',
                'url:https',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                    $allowedHosts = ['www.google.com', 'maps.google.com', 'www.openstreetmap.org'];
                    if (!in_array($host, $allowedHosts, true)) {
                        $fail('Link peta harus berasal dari embed Google Maps atau OpenStreetMap (HTTPS).');
                    }
                },
            ],

            'social_facebook' => ['nullable', 'url'],
            'social_instagram' => ['nullable', 'url'],
            'social_youtube' => ['nullable', 'url'],
            'contact_whatsapp' => ['nullable', 'string', 'regex:/^[0-9]{8,16}$/'],
            'whatsapp_message' => ['nullable', 'string', 'max:500'],
            'whatsapp_greeting' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'visi.id.required' => 'Visi sekolah wajib diisi.',
            'kepsek_image.image' => 'Foto kepala sekolah harus berupa file gambar yang valid.',
            'kepsek_image.mimes' => 'Format foto kepala sekolah harus JPG, JPEG, PNG, GIF, atau WEBP.',
            'kepsek_image.max' => 'Ukuran foto kepala sekolah maksimal 10 MB.',
            'stat_student.min' => 'Jumlah siswa tidak boleh bernilai negatif.',
            'stat_teacher.min' => 'Jumlah guru & staf tidak boleh bernilai negatif.',
            'stat_class.min' => 'Jumlah rombongan belajar tidak boleh bernilai negatif.',
            'stat_achievement.min' => 'Jumlah prestasi tidak boleh bernilai negatif.',
            'contact_map.url' => 'Link Google Maps Embed harus berupa URL HTTPS yang valid.',
            'contact_whatsapp.regex' => 'Nomor WhatsApp harus berupa angka valid (contoh: 6282260101234).',
        ];
    }
}
