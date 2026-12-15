<?php

namespace App\Http\Controllers\Admin;

use App\Exports\TestimonialTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\TestimonialImport;
use App\Models\Testimonial;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class TestimonialController extends Controller
{
    public function index()
    {
        $testimonials = Testimonial::latest()->get();
        return view('admin.testimonials.index', compact('testimonials'));
    }

    public function create()
    {
        return view('admin.testimonials.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'role' => 'required|string|max:255',
            'quote' => 'required|array',
            'quote.id' => 'required|string|max:2000',
            'quote.en' => 'nullable|string|max:2000',
            'quote.ar' => 'nullable|string|max:2000',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
        ]);

        $testimonial = new Testimonial();
        $testimonial->name = $request->input('name');
        $testimonial->role = $request->input('role');
        foreach (['id', 'en', 'ar'] as $locale) {
            if ($request->filled("quote.{$locale}")) {
                $testimonial->setTranslation('quote', $locale, $request->input("quote.{$locale}"));
            }
        }

        if ($request->hasFile('avatar')) {
            $testimonial->avatar_path = ImageService::uploadAndConvertToWebp($request->file('avatar'), 'testimonials');
        }

        $testimonial->save();

        return redirect()->route('admin.testimonials.index')->with('success', 'Testimoni berhasil ditambahkan');
    }

    public function edit(Testimonial $testimonial)
    {
        return view('admin.testimonials.edit', compact('testimonial'));
    }

    public function update(Request $request, Testimonial $testimonial)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'role' => 'required|string|max:255',
            'quote' => 'required|array',
            'quote.id' => 'required|string|max:2000',
            'quote.en' => 'nullable|string|max:2000',
            'quote.ar' => 'nullable|string|max:2000',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
        ]);

        $testimonial->name = $request->input('name');
        $testimonial->role = $request->input('role');
        $testimonial->setTranslation('quote', 'id', $request->input('quote.id'));
        foreach (['en', 'ar'] as $locale) {
            if ($request->has("quote.{$locale}")) {
                $val = (string) $request->input("quote.{$locale}", '');
                if ($val !== '') {
                    $testimonial->setTranslation('quote', $locale, $val);
                }
            }
        }

        if ($request->hasFile('avatar')) {
            if ($testimonial->avatar_path && !filter_var($testimonial->avatar_path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($testimonial->avatar_path)) {
                Storage::disk('public')->delete($testimonial->avatar_path);
            }
            $testimonial->avatar_path = ImageService::uploadAndConvertToWebp($request->file('avatar'), 'testimonials');
        }

        $testimonial->save();

        return redirect()->route('admin.testimonials.index')->with('success', 'Testimoni berhasil diperbarui');
    }

    public function destroy(Testimonial $testimonial)
    {
        if ($testimonial->avatar_path && !filter_var($testimonial->avatar_path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($testimonial->avatar_path)) {
            Storage::disk('public')->delete($testimonial->avatar_path);
        }

        $testimonial->delete();

        return redirect()->route('admin.testimonials.index')->with('success', 'Testimoni berhasil dihapus');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            Excel::import(new TestimonialImport, $request->file('file'));
            return redirect()->route('admin.testimonials.index')->with('success', 'Data testimoni berhasil diimport!');
        } catch (\Throwable $e) {
            return redirect()->route('admin.testimonials.index')->with('error', 'Terjadi kesalahan saat mengimport: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new TestimonialTemplateExport, 'Template_Import_Testimoni.xlsx');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:testimonials,id',
        ]);

        $items = Testimonial::whereIn('id', $request->ids)->get();

        foreach ($items as $item) {
            if ($item->avatar_path && !filter_var($item->avatar_path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($item->avatar_path)) {
                Storage::disk('public')->delete($item->avatar_path);
            }
            $item->delete();
        }

        return response()->json(['success' => true, 'message' => 'Testimoni terpilih berhasil dihapus.']);
    }
}
