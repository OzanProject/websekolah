<?php

namespace App\Http\Requests\Admin;

use App\Models\Download;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class StoreDownloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('slug')) {
            $this->merge([
                'slug' => Str::slug((string) $this->input('slug')),
            ]);
        }
        if ($this->filled('category')) {
            $this->merge([
                'category' => trim((string) $this->input('category')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9\-]+$/', 'unique:downloads,slug'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'file' => [
                'required',
                'file',
                'max:20480',
                'mimes:' . implode(',', Download::ALLOWED_EXTENSIONS),
                self::safeDocumentFileRule(),
            ],
        ];
    }

    public static function safeDocumentFileRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (!$value instanceof UploadedFile) {
                return;
            }

            $ext = strtolower($value->getClientOriginalExtension());
            if (!in_array($ext, Download::ALLOWED_EXTENSIONS, true)) {
                $fail('Ekstensi file tidak diizinkan. Gunakan PDF, Word, Excel, PowerPoint, TXT, CSV, atau ZIP.');
                return;
            }

            // Block dangerous double extensions like shell.php.pdf
            $originalLower = strtolower($value->getClientOriginalName());
            if (preg_match('/\.(php|phtml|phar|exe|bat|cmd|sh|js|jsp|asp|aspx|cgi|dll|vbs|scr)\./i', $originalLower)) {
                $fail('Nama file mengandung ekstensi berbahaya yang tidak diizinkan.');
                return;
            }

            $realMime = strtolower((string) $value->getMimeType());
            $blockedMimes = [
                'text/html',
                'text/x-php',
                'application/x-php',
                'application/x-httpd-php',
                'application/javascript',
                'text/javascript',
                'application/x-executable',
                'application/x-dosexec',
                'application/x-msdownload',
                'image/svg+xml',
            ];

            if (in_array($realMime, $blockedMimes, true) || !in_array($realMime, Download::ALLOWED_MIMES, true)) {
                $fail('Tipe konten file tidak valid atau tidak diizinkan demi keamanan.');
                return;
            }

            // Scan header bytes for embedded PHP/script polyglot payloads
            $realPath = $value->getRealPath();
            if ($realPath && is_readable($realPath)) {
                $handle = @fopen($realPath, 'rb');
                if ($handle !== false) {
                    $head = (string) fread($handle, 1024);
                    fclose($handle);

                    if (preg_match('/<\?php|<\?=|<script\b/i', $head)) {
                        $fail('File terdeteksi mengandung skrip berbahaya dan ditolak oleh sistem keamanan.');
                    }
                }
            }
        };
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul dokumen wajib diisi.',
            'category.required' => 'Kategori dokumen wajib diisi.',
            'slug.regex' => 'Slug URL hanya boleh berisi huruf kecil, angka, dan tanda strip (-).',
            'slug.unique' => 'Slug URL ini sudah digunakan oleh dokumen lain.',
            'file.required' => 'File dokumen wajib diunggah.',
            'file.max' => 'Ukuran file maksimal 20 MB.',
            'file.mimes' => 'Format file harus PDF, Word (DOC/DOCX), Excel (XLS/XLSX/CSV), PowerPoint (PPT/PPTX), TXT, RTF, OpenDocument, atau ZIP.',
        ];
    }
}
