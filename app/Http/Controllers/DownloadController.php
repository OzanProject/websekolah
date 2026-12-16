<?php

namespace App\Http\Controllers;

use App\Models\Download;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('kategori', ''));
        $type = strtolower(trim((string) $request->query('tipe', '')));

        $query = Download::active()->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if (in_array($type, ['pdf', 'word', 'excel', 'ppt', 'lainnya'], true)) {
            $query->ofTypeGroup($type);
        } else {
            $type = '';
        }

        $downloads = $query->paginate(12)->withQueryString();

        $categories = Download::active()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $totalDocuments = Download::active()->count();

        return view('pages.unduhan.index', compact(
            'downloads',
            'categories',
            'search',
            'category',
            'type',
            'totalDocuments'
        ));
    }

    public function show(string $slug)
    {
        $download = Download::active()->where('slug', $slug)->firstOrFail();

        $relatedDownloads = Download::active()
            ->where('id', '!=', $download->id)
            ->where('category', $download->category)
            ->latest()
            ->take(4)
            ->get();

        if ($relatedDownloads->isEmpty()) {
            $relatedDownloads = Download::active()
                ->where('id', '!=', $download->id)
                ->latest()
                ->take(4)
                ->get();
        }

        return view('pages.unduhan.show', compact('download', 'relatedDownloads'));
    }

    public function download(string $slug)
    {
        $download = Download::active()->where('slug', $slug)->firstOrFail();

        $safePath = $this->resolveSafeFilePath($download->file_path);
        if (!$safePath) {
            abort(404, 'Berkas dokumen tidak ditemukan di server.');
        }

        $download->increment('download_count');

        return response()->download($safePath, $download->safe_download_filename, [
            'Content-Type' => $download->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Cache-Control' => 'private, no-transform',
        ]);
    }

    private function resolveSafeFilePath(string $relativePath): ?string
    {
        $disk = Storage::disk('local');
        if (!$disk->exists($relativePath)) {
            return null;
        }

        $baseDir = realpath($disk->path('downloads'));
        $targetFile = realpath($disk->path($relativePath));

        if ($baseDir === false || $targetFile === false) {
            return null;
        }

        if (!str_starts_with($targetFile, $baseDir . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $targetFile;
    }
}
