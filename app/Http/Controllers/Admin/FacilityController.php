<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FacilityTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFacilityRequest;
use App\Http\Requests\Admin\UpdateFacilityRequest;
use App\Imports\FacilityImport;
use App\Models\Facility;
use App\Services\ImageService;
use App\Support\IconHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class FacilityController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Facility::select(['id', 'title', 'description', 'image_path', 'icon', 'created_at'])->latest();

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('checkbox', function (Facility $row) {
                    return '<input type="checkbox" class="checkItem" value="' . $row->id . '">';
                })
                ->addColumn('image', function (Facility $row) {
                    if (!$row->image_path) {
                        return '<span class="badge badge-secondary">Tidak ada</span>';
                    }

                    $url = filter_var($row->image_path, FILTER_VALIDATE_URL)
                        ? $row->image_path
                        : Storage::url($row->image_path);
                    $alt = e($row->getTranslation('title', 'id', false) ?: $row->title);

                    return '<img src="' . e($url) . '" alt="' . $alt . '" class="img-thumbnail" style="width:68px;height:48px;object-fit:cover;" loading="lazy">';
                })
                ->editColumn('icon', function (Facility $row) {
                    if (empty($row->icon)) {
                        return '<span class="text-muted">-</span>';
                    }

                    $lucideComponent = IconHelper::lucide($row->icon, 'building-2');
                    $slug = IconHelper::lucideSlug($row->icon, 'building-2');
                    try {
                        $svg = Blade::render('<x-dynamic-component :component="$comp" style="width:18px;height:18px;" />', [
                            'comp' => $lucideComponent,
                        ]);
                    } catch (\Throwable $e) {
                        $svg = '<i class="fas fa-building"></i>';
                    }

                    return '<span class="d-inline-flex align-items-center" style="gap:6px;">'
                        . '<span class="d-inline-flex align-items-center justify-content-center rounded bg-light border text-primary" style="width:30px;height:30px;">' . $svg . '</span>'
                        . '<span class="badge badge-light border text-muted">' . e($slug) . '</span>'
                        . '</span>';
                })
                ->editColumn('title', function (Facility $row) {
                    return $row->getTranslation('title', 'id', false) ?: $row->title;
                })
                ->editColumn('description', function (Facility $row) {
                    $desc = $row->getTranslation('description', 'id', false) ?: $row->description;
                    return $desc ? Str::limit((string) $desc, 65) : '-';
                })
                ->addColumn('action', function (Facility $row) {
                    $editUrl = route('admin.facilities.edit', $row->id);
                    $deleteUrl = route('admin.facilities.destroy', $row->id);
                    $csrf = csrf_token();

                    return '
                        <a href="' . $editUrl . '" class="btn btn-sm btn-info" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline swal-delete-form" data-confirm-msg="Apakah Anda yakin ingin menghapus fasilitas ini?">
                            <input type="hidden" name="_token" value="' . $csrf . '">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    ';
                })
                ->rawColumns(['checkbox', 'image', 'icon', 'action'])
                ->make(true);
        }

        return view('admin.facilities.index');
    }

    public function create()
    {
        $iconOptions = IconHelper::programIconOptions();

        return view('admin.facilities.create', compact('iconOptions'));
    }

    public function store(StoreFacilityRequest $request)
    {
        $validated = $request->validated();

        $facility = new Facility();
        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['title'] ?? [])) {
                $facility->setTranslation('title', $loc, $validated['title'][$loc]);
            }
            if (array_key_exists($loc, $validated['description'] ?? [])) {
                $facility->setTranslation('description', $loc, $validated['description'][$loc] ?? '');
            }
        }
        $facility->icon = !empty($validated['icon']) ? IconHelper::lucideSlug($validated['icon'], 'building-2') : null;

        if ($request->hasFile('image')) {
            $facility->image_path = ImageService::uploadAndConvertToWebp($request->file('image'), 'facilities');
        }

        $facility->save();

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil ditambahkan');
    }

    public function edit(Facility $facility)
    {
        $iconOptions = IconHelper::programIconOptions();
        $currentIcon = $facility->icon ? IconHelper::lucideSlug($facility->icon, 'building-2') : '';

        if ($currentIcon !== '' && !array_key_exists($currentIcon, $iconOptions)) {
            $iconOptions[$currentIcon] = ucfirst(str_replace('-', ' ', $currentIcon)) . ' (Kustom)';
        }

        return view('admin.facilities.edit', compact('facility', 'iconOptions', 'currentIcon'));
    }

    public function update(UpdateFacilityRequest $request, Facility $facility)
    {
        $validated = $request->validated();

        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['title'] ?? [])) {
                $facility->setTranslation('title', $loc, $validated['title'][$loc]);
            }
            if (array_key_exists($loc, $validated['description'] ?? [])) {
                $facility->setTranslation('description', $loc, $validated['description'][$loc] ?? '');
            }
        }
        $facility->icon = !empty($validated['icon']) ? IconHelper::lucideSlug($validated['icon'], 'building-2') : null;

        if ($request->hasFile('image')) {
            if ($facility->image_path && Storage::disk('public')->exists($facility->image_path)) {
                Storage::disk('public')->delete($facility->image_path);
            }
            $facility->image_path = ImageService::uploadAndConvertToWebp($request->file('image'), 'facilities');
        }

        $facility->save();

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil diperbarui');
    }

    public function destroy(Facility $facility)
    {
        if ($facility->image_path && Storage::disk('public')->exists($facility->image_path)) {
            Storage::disk('public')->delete($facility->image_path);
        }

        $facility->delete();

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil dihapus');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:facilities,id',
        ]);

        $facilities = Facility::whereIn('id', $request->ids)->get();

        foreach ($facilities as $facility) {
            /** @var \App\Models\Facility $facility */
            if ($facility->image_path && Storage::disk('public')->exists($facility->image_path)) {
                Storage::disk('public')->delete($facility->image_path);
            }
            $facility->delete();
        }

        return response()->json(['success' => true, 'message' => 'Fasilitas terpilih berhasil dihapus.']);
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
            Excel::import(new FacilityImport, $request->file('file'));
            return redirect()->route('admin.facilities.index')->with('success', 'Data fasilitas berhasil diimport!');
        } catch (\Exception $e) {
            return redirect()->route('admin.facilities.index')->with('error', 'Terjadi kesalahan saat mengimport: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new FacilityTemplateExport, 'Template_Import_Fasilitas.xlsx');
    }
}
