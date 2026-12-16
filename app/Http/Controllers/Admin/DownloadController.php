<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDownloadRequest;
use App\Http\Requests\Admin\UpdateDownloadRequest;
use App\Models\Download;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class DownloadController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Download::query()->latest();

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('checkbox', fn (Download $item) => '<input type="checkbox" class="checkItem" value="' . $item->id . '">')
                ->editColumn('title', function (Download $item) {
                    $meta = $item->badge_meta;
                    $desc = $item->description ? '<div class="small text-muted">' . e(Str::limit($item->description, 75)) . '</div>' : '';
                    $publicLink = route('downloads.show', $item->slug);

                    return '<div class="d-flex align-items-start" style="gap: 0.65rem;">'
                        . '<i class="' . $meta['fa_icon'] . ' fa-lg mt-1"></i>'
                        . '<div>'
                        . '<strong>' . e($item->title) . '</strong>'
                        . $desc
                        . '<div class="small text-muted mt-1"><code>/unduhan/' . e($item->slug) . '</code></div>'
                        . '</div>'
                        . '</div>';
                })
                ->addColumn('file_info', function (Download $item) {
                    $meta = $item->badge_meta;
                    return '<span class="badge ' . $meta['bs_badge'] . ' mr-1">' . e($meta['label']) . '</span>'
                        . '<span class="small text-muted">' . e($item->formatted_size) . '</span>';
                })
                ->editColumn('category', fn (Download $item) => '<span class="badge badge-light border">' . e($item->category) . '</span>')
                ->editColumn('download_count', fn (Download $item) => '<span class="badge badge-info"><i class="fas fa-download mr-1"></i>' . number_format($item->download_count) . '</span>')
                ->editColumn('is_active', function (Download $item) {
                    return $item->is_active
                        ? '<span class="badge badge-success"><i class="fas fa-globe mr-1"></i> Publik</span>'
                        : '<span class="badge badge-secondary"><i class="fas fa-eye-slash mr-1"></i> Draft</span>';
                })
                ->addColumn('action', function (Download $item) {
                    $downloadUrl = route('admin.downloads.file', $item->id);
                    $editUrl = route('admin.downloads.edit', $item->id);
                    $deleteUrl = route('admin.downloads.destroy', $item->id);
                    $publicBtn = $item->is_active
                        ? '<a href="' . e(route('downloads.show', $item->slug)) . '" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary" title="Lihat Halaman Publik"><i class="fas fa-external-link-alt"></i></a> '
                        : '';

                    return $publicBtn
                        . '<a href="' . e($downloadUrl) . '" class="btn btn-sm btn-success" title="Unduh File"><i class="fas fa-download"></i></a> '
                        . '<a href="' . e($editUrl) . '" class="btn btn-sm btn-info" title="Edit"><i class="fas fa-edit"></i></a> '
                        . '<form action="' . e($deleteUrl) . '" method="POST" class="d-inline swal-delete-form" data-confirm-msg="Hapus dokumen ini secara permanen beserta file fisiknya?">'
                        . csrf_field()
                        . method_field('DELETE')
                        . '<button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>'
                        . '</form>';
                })
                ->rawColumns(['checkbox', 'title', 'file_info', 'category', 'download_count', 'is_active', 'action'])
                ->make(true);
        }

        $stats = [
            'total' => Download::count(),
            'active' => Download::active()->count(),
            'total_downloads' => (int) Download::sum('download_count'),
        ];

        return view('admin.downloads.index', compact('stats'));
    }

    public function create()
    {
        $categories = $this->categorySuggestions();
        return view('admin.downloads.create', compact('categories'));
    }

    public function store(StoreDownloadRequest $request)
    {
        $uploaded = $this->storePrivateDocument($request->file('file'));

        $baseSlug = $request->filled('slug')
            ? $request->input('slug')
            : $request->input('title');

        Download::create([
            'title' => trim($request->input('title')),
            'slug' => Download::generateUniqueSlug($baseSlug),
            'category' => $request->input('category'),
            'description' => $request->input('description'),
            'file_path' => $uploaded['path'],
            'original_name' => $uploaded['original_name'],
            'file_extension' => $uploaded['extension'],
            'mime_type' => $uploaded['mime_type'],
            'file_size' => $uploaded['size'],
            'is_active' => $request->boolean('is_active'),
            'uploaded_by' => auth()->id(),
        ]);

        return redirect()->route('admin.downloads.index')->with('success', 'Dokumen unduhan berhasil ditambahkan.');
    }

    public function edit(Download $download)
    {
        $categories = $this->categorySuggestions();
        return view('admin.downloads.edit', compact('download', 'categories'));
    }

    public function update(UpdateDownloadRequest $request, Download $download)
    {
        $slug = $download->slug;
        if ($request->filled('slug') && $request->input('slug') !== $download->slug) {
            $slug = Download::generateUniqueSlug($request->input('slug'), $download->id);
        }

        $data = [
            'title' => trim($request->input('title')),
            'slug' => $slug,
            'category' => $request->input('category'),
            'description' => $request->input('description'),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('file')) {
            $oldPath = $download->file_path;
            $uploaded = $this->storePrivateDocument($request->file('file'));

            $data['file_path'] = $uploaded['path'];
            $data['original_name'] = $uploaded['original_name'];
            $data['file_extension'] = $uploaded['extension'];
            $data['mime_type'] = $uploaded['mime_type'];
            $data['file_size'] = $uploaded['size'];

            if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        $download->update($data);

        return redirect()->route('admin.downloads.index')->with('success', 'Dokumen unduhan berhasil diperbarui.');
    }

    public function destroy(Download $download)
    {
        if ($download->file_path && Storage::disk('local')->exists($download->file_path)) {
            Storage::disk('local')->delete($download->file_path);
        }

        $download->delete();

        return redirect()->route('admin.downloads.index')->with('success', 'Dokumen unduhan berhasil dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:downloads,id',
        ]);

        $items = Download::whereIn('id', $request->ids)->get();
        foreach ($items as $item) {
            if ($item->file_path && Storage::disk('local')->exists($item->file_path)) {
                Storage::disk('local')->delete($item->file_path);
            }
            $item->delete();
        }

        return response()->json(['success' => true, 'message' => 'Dokumen terpilih berhasil dihapus.']);
    }

    /**
     * Allow authenticated staff to download even draft files safely for verification.
     */
    public function downloadFile(Download $download)
    {
        $disk = Storage::disk('local');
        if (!$disk->exists($download->file_path)) {
            return back()->with('error', 'Berkas fisik tidak ditemukan di penyimpanan.');
        }

        $baseDir = realpath($disk->path('downloads'));
        $targetFile = realpath($disk->path($download->file_path));

        if ($baseDir === false || $targetFile === false || !str_starts_with($targetFile, $baseDir . DIRECTORY_SEPARATOR)) {
            return back()->with('error', 'Path berkas tidak valid.');
        }

        return response()->download($targetFile, $download->safe_download_filename, [
            'Content-Type' => $download->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
        ]);
    }

    private function storePrivateDocument(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $storedName = Str::uuid()->toString() . '.' . $extension;
        $path = $file->storeAs('downloads', $storedName, 'local');

        return [
            'path' => $path,
            'original_name' => basename($file->getClientOriginalName()),
            'extension' => $extension,
            'mime_type' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
            'size' => (int) ($file->getSize() ?: 0),
        ];
    }

    private function categorySuggestions(): array
    {
        $existing = Download::query()->select('category')->distinct()->pluck('category')->all();
        return array_values(array_unique(array_merge(Download::DEFAULT_CATEGORIES, $existing)));
    }
}
