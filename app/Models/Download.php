<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Download extends Model
{
    public const ALLOWED_EXTENSIONS = [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'csv',
        'txt',
        'rtf',
        'odt',
        'ods',
        'odp',
        'zip',
    ];

    public const ALLOWED_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/csv',
        'text/plain',
        'application/csv',
        'application/rtf',
        'text/rtf',
        'application/vnd.oasis.opendocument.text',
        'application/vnd.oasis.opendocument.spreadsheet',
        'application/vnd.oasis.opendocument.presentation',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream', // Some older Office/ZIP uploads report octet-stream; still gated by extension allowlist
    ];

    public const DEFAULT_CATEGORIES = [
        'Akademik',
        'PPDB',
        'Kurikulum',
        'Formulir',
        'Surat Edaran',
        'Modul Belajar',
        'Tata Tertib',
        'Umum',
    ];

    protected $fillable = [
        'title',
        'slug',
        'category',
        'description',
        'file_path',
        'original_name',
        'file_extension',
        'mime_type',
        'file_size',
        'download_count',
        'is_active',
        'uploaded_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'file_size' => 'integer',
        'download_count' => 'integer',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfTypeGroup(Builder $query, string $group): Builder
    {
        return match (strtolower($group)) {
            'pdf' => $query->where('file_extension', 'pdf'),
            'word' => $query->whereIn('file_extension', ['doc', 'docx', 'odt', 'rtf']),
            'excel' => $query->whereIn('file_extension', ['xls', 'xlsx', 'ods', 'csv']),
            'ppt' => $query->whereIn('file_extension', ['ppt', 'pptx', 'odp']),
            'lainnya' => $query->whereIn('file_extension', ['txt', 'zip']),
            default => $query,
        };
    }

    public function getFileTypeGroupAttribute(): string
    {
        return match (strtolower((string) $this->file_extension)) {
            'pdf' => 'PDF',
            'doc', 'docx', 'odt', 'rtf' => 'Word',
            'xls', 'xlsx', 'ods', 'csv' => 'Excel',
            'ppt', 'pptx', 'odp' => 'PowerPoint',
            'zip' => 'Arsip ZIP',
            default => strtoupper((string) $this->file_extension ?: 'FILE'),
        };
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getSafeDownloadFilenameAttribute(): string
    {
        $base = Str::slug($this->title ?: pathinfo($this->original_name, PATHINFO_FILENAME));
        if ($base === '') {
            $base = 'dokumen';
        }
        $ext = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $this->file_extension));
        return $ext !== '' ? "{$base}.{$ext}" : $base;
    }

    /**
     * Badge styling metadata for frontend (Tailwind) and admin (Bootstrap).
     */
    public function getBadgeMetaAttribute(): array
    {
        return match (strtolower((string) $this->file_extension)) {
            'pdf' => [
                'label' => 'PDF',
                'tw_bg' => 'bg-red-50 text-red-700 border-red-200',
                'tw_icon_bg' => 'bg-red-100 text-red-600',
                'bs_badge' => 'badge-danger',
                'fa_icon' => 'fas fa-file-pdf text-danger',
            ],
            'doc', 'docx', 'odt', 'rtf' => [
                'label' => strtoupper($this->file_extension),
                'tw_bg' => 'bg-blue-50 text-blue-700 border-blue-200',
                'tw_icon_bg' => 'bg-blue-100 text-blue-600',
                'bs_badge' => 'badge-primary',
                'fa_icon' => 'fas fa-file-word text-primary',
            ],
            'xls', 'xlsx', 'ods', 'csv' => [
                'label' => strtoupper($this->file_extension),
                'tw_bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'tw_icon_bg' => 'bg-emerald-100 text-emerald-600',
                'bs_badge' => 'badge-success',
                'fa_icon' => 'fas fa-file-excel text-success',
            ],
            'ppt', 'pptx', 'odp' => [
                'label' => strtoupper($this->file_extension),
                'tw_bg' => 'bg-amber-50 text-amber-800 border-amber-200',
                'tw_icon_bg' => 'bg-amber-100 text-amber-700',
                'bs_badge' => 'badge-warning',
                'fa_icon' => 'fas fa-file-powerpoint text-warning',
            ],
            'zip' => [
                'label' => 'ZIP',
                'tw_bg' => 'bg-purple-50 text-purple-700 border-purple-200',
                'tw_icon_bg' => 'bg-purple-100 text-purple-600',
                'bs_badge' => 'badge-secondary',
                'fa_icon' => 'fas fa-file-archive text-secondary',
            ],
            default => [
                'label' => strtoupper((string) $this->file_extension ?: 'FILE'),
                'tw_bg' => 'bg-slate-100 text-slate-700 border-slate-200',
                'tw_icon_bg' => 'bg-slate-100 text-slate-600',
                'bs_badge' => 'badge-secondary',
                'fa_icon' => 'fas fa-file-alt text-secondary',
            ],
        };
    }

    public static function generateUniqueSlug(string $baseText, ?int $ignoreId = null): string
    {
        $base = Str::slug($baseText) ?: 'dokumen';
        $slug = $base;
        $counter = 2;

        while (
            static::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
