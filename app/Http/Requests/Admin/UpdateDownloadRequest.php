<?php

namespace App\Http\Requests\Admin;

use App\Models\Download;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateDownloadRequest extends FormRequest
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
        $download = $this->route('download');
        $downloadId = is_object($download) ? $download->id : $download;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9\-]+$/',
                Rule::unique('downloads', 'slug')->ignore($downloadId),
            ],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'file' => [
                'nullable',
                'file',
                'max:20480',
                'mimes:' . implode(',', Download::ALLOWED_EXTENSIONS),
                StoreDownloadRequest::safeDocumentFileRule(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul dokumen wajib diisi.',
            'category.required' => 'Kategori dokumen wajib diisi.',
            'slug.regex' => 'Slug URL hanya boleh berisi huruf kecil, angka, dan tanda strip (-).',
            'slug.unique' => 'Slug URL ini sudah digunakan oleh dokumen lain.',
            'file.max' => 'Ukuran file maksimal 20 MB.',
            'file.mimes' => 'Format file harus PDF, Word (DOC/DOCX), Excel (XLS/XLSX/CSV), PowerPoint (PPT/PPTX), TXT, RTF, OpenDocument, atau ZIP.',
        ];
    }
}
