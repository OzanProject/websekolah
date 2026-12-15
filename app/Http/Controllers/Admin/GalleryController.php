<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Gallery;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\GalleryImport;
use App\Exports\GalleryTemplateExport;

class GalleryController extends Controller
{
    public function index()
    {
        $galleries = Gallery::latest()->get();
        return view('admin.galleries.index', compact('galleries'));
    }

    public function create()
    {
        return view('admin.galleries.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'nullable|array',
            'title.id' => 'nullable|string|max:255',
            'images' => 'required|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'start_index' => 'nullable|integer|min:1',
            'total_count' => 'nullable|integer|min:1',
            'is_last_batch' => 'nullable|boolean',
        ]);

        $baseTitle = $request->input('title.id');
        $images = $request->file('images');
        $count = count($images);
        $startIndex = (int) $request->input('start_index', 1);
        $totalCount = max((int) $request->input('total_count', $count), $count);

        foreach ($images as $index => $image) {
            $imagePath = \App\Services\ImageService::uploadAndConvertToWebp($image, 'galleries');
            
            // Jika ada judul, gunakan judul + nomor urut (jika upload lebih dari 1)
            // Jika tidak ada judul, gunakan nama asli file (tanpa ekstensi)
            $seq = $startIndex + $index;
            $titleStr = $baseTitle 
                ? ($totalCount > 1 ? $baseTitle . ' ' . $seq : $baseTitle) 
                : pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME);

            Gallery::create([
                'title' => ['id' => $titleStr],
                'image_path' => $imagePath
            ]);
        }

        if ($request->expectsJson()) {
            if ($request->boolean('is_last_batch', true)) {
                session()->flash('success', $totalCount . ' Foto galeri berhasil ditambahkan');
            }

            return response()->json([
                'success' => true,
                'uploaded' => $count,
                'redirect' => route('admin.galleries.index'),
            ]);
        }

        return redirect()->route('admin.galleries.index')->with('success', $count . ' Foto galeri berhasil ditambahkan');
    }

    public function edit(Gallery $gallery)
    {
        return view('admin.galleries.edit', compact('gallery'));
    }

    public function update(Request $request, Gallery $gallery)
    {
        $request->validate([
            'title' => 'required|array',
            'title.id' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
        ]);

        $gallery->setTranslation('title', 'id', $request->input('title.id'));

        if ($request->hasFile('image')) {
            if ($gallery->image_path && !filter_var($gallery->image_path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($gallery->image_path)) {
                Storage::disk('public')->delete($gallery->image_path);
            }
            $gallery->image_path = \App\Services\ImageService::uploadAndConvertToWebp($request->file('image'), 'galleries');
        }

        $gallery->save();

        return redirect()->route('admin.galleries.index')->with('success', 'Foto galeri berhasil diperbarui');
    }

    public function destroy(Gallery $gallery)
    {
        if ($gallery->image_path && !filter_var($gallery->image_path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($gallery->image_path)) {
            Storage::disk('public')->delete($gallery->image_path);
        }
        
        $gallery->delete();

        return redirect()->route('admin.galleries.index')->with('success', 'Foto galeri berhasil dihapus');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:galleries,id',
        ]);

        $galleries = Gallery::whereIn('id', $request->ids)->get();

        foreach ($galleries as $gallery) {
            /** @var \App\Models\Gallery $gallery */
            if ($gallery->image_path && !filter_var($gallery->image_path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($gallery->image_path)) {
                Storage::disk('public')->delete($gallery->image_path);
            }
            $gallery->delete();
        }

        return response()->json(['success' => true, 'message' => 'Foto terpilih berhasil dihapus.']);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            Excel::import(new GalleryImport, $request->file('file'));
            return redirect()->route('admin.galleries.index')->with('success', 'Data galeri berhasil diimport!');
        } catch (\Exception $e) {
            return redirect()->route('admin.galleries.index')->with('error', 'Terjadi kesalahan saat mengimport: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new GalleryTemplateExport, 'Template_Import_Galeri.xlsx');
    }
}
