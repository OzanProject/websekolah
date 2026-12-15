<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveVideoRequest extends FormRequest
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
            'description.id' => ['nullable', 'string', 'max:1000'],
            'url' => [
                'required',
                'url',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $url = trim((string) $value);
                    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                    $allowedHosts = [
                        'youtube.com',
                        'www.youtube.com',
                        'm.youtube.com',
                        'youtu.be',
                        'www.youtu.be',
                        'youtube-nocookie.com',
                        'www.youtube-nocookie.com',
                    ];

                    if (!in_array($host, $allowedHosts, true)) {
                        $fail('URL harus berasal dari YouTube (youtube.com atau youtu.be).');
                        return;
                    }

                    if (!preg_match('/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?.*?v=|embed\/|shorts\/|live\/))([A-Za-z0-9_-]{11})/i', $url)) {
                        $fail('URL YouTube tidak mengandung ID video yang valid.');
                    }
                },
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.id.required' => 'Judul video wajib diisi.',
            'url.required' => 'URL YouTube wajib diisi.',
            'url.url' => 'Format URL YouTube tidak valid.',
        ];
    }
}
