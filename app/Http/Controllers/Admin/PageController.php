<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePageRequest;
use App\Http\Requests\Admin\UpdatePageRequest;
use App\Models\Page;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class PageController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Page::query()->latest();

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('title', fn (Page $page) => '<strong>' . e($page->title) . '</strong>')
                ->addColumn('url', function (Page $page) {
                    $url = url('halaman/' . $page->slug);
                    return '<a href="' . e($url) . '" target="_blank" rel="noopener">/halaman/' . e($page->slug) . ' <i class="fas fa-external-link-alt text-xs ml-1"></i></a>';
                })
                ->editColumn('is_active', function (Page $page) {
                    return $page->is_active
                        ? '<span class="badge badge-success"><i class="fas fa-globe mr-1"></i> Aktif / Publik</span>'
                        : '<span class="badge badge-secondary"><i class="fas fa-eye-slash mr-1"></i> Draft</span>';
                })
                ->addColumn('action', function (Page $page) {
                    $editUrl = route('admin.pages.edit', $page->id);
                    $deleteUrl = route('admin.pages.destroy', $page->id);

                    return '
                        <a href="' . e($editUrl) . '" class="btn btn-sm btn-info" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form action="' . e($deleteUrl) . '" method="POST" class="d-inline swal-delete-form" data-confirm-msg="Apakah Anda yakin ingin menghapus halaman ini?">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    ';
                })
                ->rawColumns(['title', 'url', 'is_active', 'action'])
                ->make(true);
        }

        return view('admin.pages.index');
    }

    public function create()
    {
        return view('admin.pages.create');
    }

    public function store(StorePageRequest $request)
    {
        $baseSlug = $request->filled('slug')
            ? $request->input('slug')
            : Str::slug($request->input('title'));

        $slug = $this->generateUniqueSlug($baseSlug ?: 'halaman');

        Page::create([
            'title' => $request->input('title'),
            'slug' => $slug,
            'content' => HtmlSanitizer::clean($request->input('content')),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.pages.index')->with('success', 'Halaman berhasil dibuat!');
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(UpdatePageRequest $request, Page $page)
    {
        $slug = $page->slug;

        if ($request->filled('slug') && $request->input('slug') !== $page->slug) {
            $slug = $this->generateUniqueSlug($request->input('slug'), $page->id);
        }

        $page->update([
            'title' => $request->input('title'),
            'slug' => $slug,
            'content' => HtmlSanitizer::clean($request->input('content')),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.pages.index')->with('success', 'Halaman berhasil diperbarui!');
    }

    public function destroy(Page $page)
    {
        $page->delete();
        return redirect()->route('admin.pages.index')->with('success', 'Halaman berhasil dihapus!');
    }

    private function generateUniqueSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug;
        $counter = 2;

        while (
            Page::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
