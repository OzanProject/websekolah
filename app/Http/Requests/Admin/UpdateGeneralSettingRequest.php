<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGeneralSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $safeUrlRule = function (string $attribute, mixed $value, \Closure $fail): void {
            $url = trim((string) $value);
            if ($url === '') {
                return;
            }

            if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
                $fail('URL tidak boleh menggunakan skema berbahaya (javascript:, data:, vbscript:).');
                return;
            }

            $isRelativeOrAnchor = str_starts_with($url, '/') || str_starts_with($url, '#');
            $isHttpUrl = (bool) preg_match('/^https?:\/\//i', $url) && filter_var($url, FILTER_VALIDATE_URL);

            if (!$isRelativeOrAnchor && !$isHttpUrl) {
                $fail('URL harus diawali "/", "#", "http://", atau "https://".');
            }
        };

        return [
            'school_name' => ['nullable', 'string', 'max:255'],
            'school_tagline' => ['nullable', 'string', 'max:255'],
            'school_description' => ['nullable', 'string', 'max:1000'],
            'school_npsn' => ['nullable', 'string', 'max:50'],
            'school_nss' => ['nullable', 'string', 'max:50'],
            'school_accreditation' => ['nullable', 'string', 'max:50'],
            'school_logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
            'remove_school_logo' => ['nullable', 'boolean'],

            'google_site_verification' => ['nullable', 'string', 'max:1000'],
            'google_analytics' => ['nullable', 'string', 'max:5000'],
            'google_tag_manager' => ['nullable', 'string', 'max:5000'],
            'tinymce_api_key' => ['nullable', 'string', 'max:255'],

            'hero_btn1_text' => ['nullable', 'string', 'max:100'],
            'hero_btn1_url' => ['nullable', 'string', 'max:255', $safeUrlRule],
            'hero_btn2_text' => ['nullable', 'string', 'max:100'],
            'hero_btn2_url' => ['nullable', 'string', 'max:255', $safeUrlRule],

            'slides' => ['nullable', 'array', 'max:10'],
            'slides.*.tag' => ['nullable', 'string', 'max:100'],
            'slides.*.title' => ['nullable', 'string', 'max:255'],
            'slides.*.desc' => ['nullable', 'string', 'max:600'],
            'slides.*.old_image' => ['nullable', 'string', 'max:500'],
            'slides.*.image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'school_logo.image' => 'Logo sekolah harus berupa file gambar yang valid.',
            'school_logo.mimes' => 'Format logo harus JPG, JPEG, PNG, GIF, atau WEBP.',
            'school_logo.max' => 'Ukuran logo maksimal 10 MB.',
            'slides.max' => 'Maksimal 10 slide hero yang dapat ditambahkan.',
            'slides.*.image.image' => 'Gambar slide harus berupa file gambar yang valid.',
            'slides.*.image.mimes' => 'Format gambar slide harus JPG, JPEG, PNG, GIF, atau WEBP.',
            'slides.*.image.max' => 'Ukuran gambar slide maksimal 10 MB.',
        ];
    }
}
