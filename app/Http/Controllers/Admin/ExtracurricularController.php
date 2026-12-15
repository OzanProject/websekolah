<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExtracurricularRequest;
use App\Http\Requests\Admin\UpdateExtracurricularRequest;
use App\Models\Extracurricular;
use App\Services\ImageService;
use App\Support\IconHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class ExtracurricularController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Extracurricular::select(['id', 'name', 'description', 'icon', 'image_path', 'created_at'])->latest();

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('checkbox', function (Extracurricular $row) {
                    return '<input type="checkbox" class="checkItem" value="' . $row->id . '">';
                })
                ->addColumn('image', function (Extracurricular $row) {
                    if (!$row->image_path) {
                        return '<span class="badge badge-secondary">Tidak ada</span>';
                    }

                    $url = filter_var($row->image_path, FILTER_VALIDATE_URL)
                        ? $row->image_path
                        : Storage::url($row->image_path);
                    $alt = e($row->getTranslation('name', 'id', false) ?: $row->name);

                    return '<img src="' . e($url) . '" alt="' . $alt . '" class="img-thumbnail" style="width:68px;height:48px;object-fit:cover;" loading="lazy">';
                })
                ->editColumn('icon', function (Extracurricular $row) {
                    if (empty($row->icon)) {
                        return '<span class="text-muted">-</span>';
                    }

                    $lucideComponent = IconHelper::lucide($row->icon, 'activity');
                    $slug = IconHelper::lucideSlug($row->icon, 'activity');
                    try {
                        $svg = Blade::render('<x-dynamic-component :component="$comp" style="width:18px;height:18px;" />', [
                            'comp' => $lucideComponent,
                        ]);
                    } catch (\Throwable $e) {
                        $svg = '<i class="fas fa-running"></i>';
                    }

                    return '<span class="d-inline-flex align-items-center" style="gap:6px;">'
                        . '<span class="d-inline-flex align-items-center justify-content-center rounded bg-light border text-primary" style="width:30px;height:30px;">' . $svg . '</span>'
                        . '<span class="badge badge-light border text-muted">' . e($slug) . '</span>'
                        . '</span>';
                })
                ->editColumn('name', function (Extracurricular $row) {
                    return $row->getTranslation('name', 'id', false) ?: $row->name;
                })
                ->editColumn('description', function (Extracurricular $row) {
                    $desc = $row->getTranslation('description', 'id', false) ?: $row->description;
                    return $desc ? Str::limit((string) $desc, 65) : '-';
                })
                ->addColumn('action', function (Extracurricular $row) {
                    $editUrl = route('admin.extracurriculars.edit', $row->id);
                    $deleteUrl = route('admin.extracurriculars.destroy', $row->id);
                    $csrf = csrf_token();

                    return '
                        <a href="' . $editUrl . '" class="btn btn-sm btn-info" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline swal-delete-form" data-confirm-msg="Apakah Anda yakin ingin menghapus ekstrakurikuler ini?">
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

        return view('admin.extracurriculars.index');
    }

    public function create()
    {
        $iconOptions = IconHelper::programIconOptions();

        return view('admin.extracurriculars.create', compact('iconOptions'));
    }

    public function store(StoreExtracurricularRequest $request)
    {
        $validated = $request->validated();

        $item = new Extracurricular();
        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['name'] ?? [])) {
                $item->setTranslation('name', $loc, $validated['name'][$loc]);
            }
            if (array_key_exists($loc, $validated['description'] ?? [])) {
                $item->setTranslation('description', $loc, $validated['description'][$loc]);
            }
        }
        $item->icon = !empty($validated['icon']) ? IconHelper::lucideSlug($validated['icon'], 'activity') : null;

        if ($request->hasFile('image')) {
            $item->image_path = ImageService::uploadAndConvertToWebp($request->file('image'), 'extracurriculars');
        }

        $item->save();

        return redirect()->route('admin.extracurriculars.index')->with('success', 'Ekstrakurikuler berhasil ditambahkan');
    }

    public function edit(Extracurricular $extracurricular)
    {
        $iconOptions = IconHelper::programIconOptions();
        $currentIcon = $extracurricular->icon ? IconHelper::lucideSlug($extracurricular->icon, 'activity') : '';

        if ($currentIcon !== '' && !array_key_exists($currentIcon, $iconOptions)) {
            $iconOptions[$currentIcon] = ucfirst(str_replace('-', ' ', $currentIcon)) . ' (Kustom)';
        }

        return view('admin.extracurriculars.edit', compact('extracurricular', 'iconOptions', 'currentIcon'));
    }

    public function update(UpdateExtracurricularRequest $request, Extracurricular $extracurricular)
    {
        $validated = $request->validated();

        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['name'] ?? [])) {
                $extracurricular->setTranslation('name', $loc, $validated['name'][$loc]);
            }
            if (array_key_exists($loc, $validated['description'] ?? [])) {
                $extracurricular->setTranslation('description', $loc, $validated['description'][$loc]);
            }
        }
        $extracurricular->icon = !empty($validated['icon']) ? IconHelper::lucideSlug($validated['icon'], 'activity') : null;

        if ($request->hasFile('image')) {
            if ($extracurricular->image_path && Storage::disk('public')->exists($extracurricular->image_path)) {
                Storage::disk('public')->delete($extracurricular->image_path);
            }
            $extracurricular->image_path = ImageService::uploadAndConvertToWebp($request->file('image'), 'extracurriculars');
        }

        $extracurricular->save();

        return redirect()->route('admin.extracurriculars.index')->with('success', 'Ekstrakurikuler berhasil diperbarui');
    }

    public function destroy(Extracurricular $extracurricular)
    {
        if ($extracurricular->image_path && Storage::disk('public')->exists($extracurricular->image_path)) {
            Storage::disk('public')->delete($extracurricular->image_path);
        }

        $extracurricular->delete();

        return redirect()->route('admin.extracurriculars.index')->with('success', 'Ekstrakurikuler berhasil dihapus');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:extracurriculars,id',
        ]);

        $items = Extracurricular::whereIn('id', $request->ids)->get();

        foreach ($items as $item) {
            /** @var \App\Models\Extracurricular $item */
            if ($item->image_path && Storage::disk('public')->exists($item->image_path)) {
                Storage::disk('public')->delete($item->image_path);
            }
            $item->delete();
        }

        return response()->json(['success' => true, 'message' => 'Ekstrakurikuler terpilih berhasil dihapus.']);
    }
}
