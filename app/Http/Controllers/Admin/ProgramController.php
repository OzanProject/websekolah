<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ProgramTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProgramRequest;
use App\Http\Requests\Admin\UpdateProgramRequest;
use App\Imports\ProgramImport;
use App\Models\Program;
use App\Support\IconHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class ProgramController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Program::select(['id', 'title', 'description', 'icon', 'created_at'])->latest();

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('checkbox', function (Program $row) {
                    return '<input type="checkbox" class="checkItem" value="' . $row->id . '">';
                })
                ->editColumn('title', function (Program $row) {
                    return $row->getTranslation('title', 'id', false) ?: $row->title;
                })
                ->editColumn('icon', function (Program $row) {
                    if (empty($row->icon)) {
                        return '<span class="text-muted">-</span>';
                    }

                    $lucideComponent = IconHelper::lucide($row->icon, 'book-open');
                    $slug = IconHelper::lucideSlug($row->icon, 'book-open');
                    try {
                        $svg = Blade::render('<x-dynamic-component :component="$comp" style="width:18px;height:18px;" />', [
                            'comp' => $lucideComponent,
                        ]);
                    } catch (\Throwable $e) {
                        $svg = '<i class="fas fa-star"></i>';
                    }

                    return '<span class="d-inline-flex align-items-center" style="gap:6px;">'
                        . '<span class="d-inline-flex align-items-center justify-content-center rounded bg-light border text-primary" style="width:30px;height:30px;">' . $svg . '</span>'
                        . '<span class="badge badge-light border text-muted">' . e($slug) . '</span>'
                        . '</span>';
                })
                ->editColumn('description', function (Program $row) {
                    $desc = $row->getTranslation('description', 'id', false) ?: $row->description;
                    return Str::limit((string) $desc, 75);
                })
                ->addColumn('action', function (Program $row) {
                    $editUrl = route('admin.programs.edit', $row->id);
                    $deleteUrl = route('admin.programs.destroy', $row->id);
                    $csrf = csrf_token();

                    return '
                        <a href="' . $editUrl . '" class="btn btn-sm btn-info" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline swal-delete-form" data-confirm-msg="Apakah Anda yakin ingin menghapus program ini?">
                            <input type="hidden" name="_token" value="' . $csrf . '">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    ';
                })
                ->rawColumns(['checkbox', 'icon', 'action'])
                ->make(true);
        }

        return view('admin.programs.index');
    }

    public function create()
    {
        $iconOptions = IconHelper::programIconOptions();

        return view('admin.programs.create', compact('iconOptions'));
    }

    public function store(StoreProgramRequest $request)
    {
        $validated = $request->validated();

        $program = new Program();
        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['title'] ?? [])) {
                $program->setTranslation('title', $loc, $validated['title'][$loc]);
            }
            if (array_key_exists($loc, $validated['description'] ?? [])) {
                $program->setTranslation('description', $loc, $validated['description'][$loc]);
            }
        }
        $program->icon = !empty($validated['icon']) ? IconHelper::lucideSlug($validated['icon']) : null;
        $program->save();

        return redirect()->route('admin.programs.index')->with('success', 'Program berhasil ditambahkan');
    }

    public function edit(Program $program)
    {
        $iconOptions = IconHelper::programIconOptions();
        $currentIcon = $program->icon ? IconHelper::lucideSlug($program->icon) : '';

        if ($currentIcon !== '' && !array_key_exists($currentIcon, $iconOptions)) {
            $iconOptions[$currentIcon] = ucfirst(str_replace('-', ' ', $currentIcon)) . ' (Kustom)';
        }

        return view('admin.programs.edit', compact('program', 'iconOptions', 'currentIcon'));
    }

    public function update(UpdateProgramRequest $request, Program $program)
    {
        $validated = $request->validated();

        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['title'] ?? [])) {
                $program->setTranslation('title', $loc, $validated['title'][$loc]);
            }
            if (array_key_exists($loc, $validated['description'] ?? [])) {
                $program->setTranslation('description', $loc, $validated['description'][$loc]);
            }
        }
        $program->icon = !empty($validated['icon']) ? IconHelper::lucideSlug($validated['icon']) : null;
        $program->save();

        return redirect()->route('admin.programs.index')->with('success', 'Program berhasil diperbarui');
    }

    public function destroy(Program $program)
    {
        $program->delete();

        return redirect()->route('admin.programs.index')->with('success', 'Program berhasil dihapus');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:programs,id',
        ]);

        Program::whereIn('id', $request->ids)->delete();

        return response()->json(['success' => true, 'message' => 'Program terpilih berhasil dihapus.']);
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
            Excel::import(new ProgramImport, $request->file('file'));
            return redirect()->route('admin.programs.index')->with('success', 'Data program berhasil diimport!');
        } catch (\Exception $e) {
            return redirect()->route('admin.programs.index')->with('error', 'Terjadi kesalahan saat mengimport: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new ProgramTemplateExport, 'Template_Import_Program.xlsx');
    }
}
