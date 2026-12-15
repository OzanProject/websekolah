<?php

namespace App\Http\Controllers\Admin;

use App\Exports\NewsTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNewsRequest;
use App\Http\Requests\Admin\UpdateNewsRequest;
use App\Imports\NewsImport;
use App\Models\Category;
use App\Models\News;
use App\Services\ImageService;
use App\Support\HtmlSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = News::with(['category:id,name', 'author:id,name'])
                ->select(['id', 'title', 'slug', 'image', 'date', 'category_id', 'author_id', 'created_at'])
                ->latest('date')
                ->latest('id');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('checkbox', function (News $row) {
                    return '<input type="checkbox" class="checkItem" value="' . $row->id . '">';
                })
                ->addColumn('thumbnail', function (News $row) {
                    if (!$row->image) {
                        return '<span class="badge badge-secondary">Tidak ada</span>';
                    }

                    $alt = e($row->getTranslation('title', 'id', false) ?: $row->title);
                    return '<img src="' . e($row->image_url) . '" alt="' . $alt . '" class="img-thumbnail" style="width:68px;height:48px;object-fit:cover;" loading="lazy">';
                })
                ->editColumn('title', function (News $row) {
                    $title = $row->getTranslation('title', 'id', false) ?: $row->title;
                    $meta = [];
                    if ($row->category) {
                        $meta[] = '<span class="badge badge-warning text-dark">' . e($row->category->name) . '</span>';
                    }
                    if ($row->author) {
                        $meta[] = '<small class="text-muted"><i class="fas fa-user mr-1"></i>' . e($row->author->name) . '</small>';
                    }
                    $metaHtml = !empty($meta) ? '<div class="mt-1">' . implode(' ', $meta) . '</div>' : '';

                    return '<strong>' . e($title) . '</strong>' . $metaHtml;
                })
                ->editColumn('date', function (News $row) {
                    return $row->date ? Carbon::parse($row->date)->translatedFormat('d F Y') : '-';
                })
                ->addColumn('action', function (News $row) {
                    $showUrl = route('admin.news.show', $row->id);
                    $editUrl = route('admin.news.edit', $row->id);
                    $deleteUrl = route('admin.news.destroy', $row->id);
                    $csrf = csrf_token();

                    return '
                        <a href="' . $showUrl . '" class="btn btn-sm btn-primary" title="Lihat">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="' . $editUrl . '" class="btn btn-sm btn-info" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline swal-delete-form" data-confirm-msg="Apakah Anda yakin ingin menghapus berita ini?">
                            <input type="hidden" name="_token" value="' . $csrf . '">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    ';
                })
                ->rawColumns(['checkbox', 'thumbnail', 'title', 'action'])
                ->make(true);
        }

        return view('admin.news.index');
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.news.create', compact('categories'));
    }

    public function store(StoreNewsRequest $request)
    {
        $validated = $request->validated();

        $news = new News();
        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['title'] ?? [])) {
                $news->setTranslation('title', $loc, $validated['title'][$loc]);
            }
            if (array_key_exists($loc, $validated['content'] ?? [])) {
                $news->setTranslation('content', $loc, HtmlSanitizer::clean($validated['content'][$loc]));
            }
        }

        $news->slug = $this->generateUniqueSlug($validated['title']['id']);
        $news->date = $validated['date'];
        $news->category_id = $validated['category_id'] ?? null;
        $news->author_id = auth()->id();

        if ($request->hasFile('image')) {
            $news->image = ImageService::uploadAndConvertToWebp($request->file('image'), 'news');
        }

        $news->save();

        return redirect()->route('admin.news.index')->with('success', 'Berita berhasil ditambahkan');
    }

    public function show(News $news)
    {
        $news->load(['category', 'author']);

        return view('admin.news.show', compact('news'));
    }

    public function edit(News $news)
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.news.edit', compact('news', 'categories'));
    }

    public function update(UpdateNewsRequest $request, News $news)
    {
        $validated = $request->validated();

        $oldTitleId = (string) $news->getTranslation('title', 'id', false);
        if ($validated['title']['id'] !== $oldTitleId) {
            $news->slug = $this->generateUniqueSlug($validated['title']['id'], $news->id);
        }

        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['title'] ?? [])) {
                $news->setTranslation('title', $loc, $validated['title'][$loc]);
            }
            if (array_key_exists($loc, $validated['content'] ?? [])) {
                $news->setTranslation('content', $loc, HtmlSanitizer::clean($validated['content'][$loc]));
            }
        }

        $news->date = $validated['date'];
        $news->category_id = $validated['category_id'] ?? null;

        if ($request->hasFile('image')) {
            if ($news->image && Storage::disk('public')->exists($news->image)) {
                Storage::disk('public')->delete($news->image);
            }
            $news->image = ImageService::uploadAndConvertToWebp($request->file('image'), 'news');
        }

        $news->save();

        return redirect()->route('admin.news.index')->with('success', 'Berita berhasil diperbarui');
    }

    public function destroy(News $news)
    {
        if ($news->image && Storage::disk('public')->exists($news->image)) {
            Storage::disk('public')->delete($news->image);
        }

        $news->delete();

        return redirect()->route('admin.news.index')->with('success', 'Berita berhasil dihapus');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:news,id',
        ]);

        $newsItems = News::whereIn('id', $request->ids)->get();

        foreach ($newsItems as $news) {
            /** @var \App\Models\News $news */
            if ($news->image && Storage::disk('public')->exists($news->image)) {
                Storage::disk('public')->delete($news->image);
            }
            $news->delete();
        }

        return response()->json(['success' => true, 'message' => 'Berita terpilih berhasil dihapus.']);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ], [
            'file.required' => 'Silakan pilih file Excel terlebih dahulu.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file Excel maksimal 2 MB.',
        ]);

        try {
            Excel::import(new NewsImport, $request->file('file'));
            return redirect()->route('admin.news.index')->with('success', 'Data berita berhasil diimport!');
        } catch (\Exception $e) {
            return redirect()->route('admin.news.index')->with('error', 'Terjadi kesalahan saat mengimport: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new NewsTemplateExport, 'Template_Import_Berita.xlsx');
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'berita';
        $slug = $base;
        $counter = 2;

        while (
            News::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
