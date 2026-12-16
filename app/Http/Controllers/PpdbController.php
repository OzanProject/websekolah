<?php

namespace App\Http\Controllers;

use App\Models\FormRequirement;
use App\Models\FormSection;
use App\Models\Ppdb;
use App\Models\SchoolProfile;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PpdbController extends Controller
{
    public function create()
    {
        $sections = FormSection::with(['fields' => function ($q) {
            $q->where('is_active', true)->orderBy('order_weight');
        }])->where('is_active', true)->orderBy('order_weight')->get();

        $requirements = FormRequirement::orderBy('order_weight')->get();

        $viewData = [
            'sections' => $sections,
            'requirements' => $requirements,
        ];

        // Preserve edit mode seamlessly if validation failed during edit submission
        $oldEditNomor = old('edit_nomor');
        if ($oldEditNomor && !session()->has('check_result')) {
            $editingPpdb = Ppdb::where('nomor', $oldEditNomor)->where('status', 'ditolak')->first();
            if ($editingPpdb) {
                $viewData['ppdb_status'] = $editingPpdb->status;
                $viewData['ppdb_nomor'] = $editingPpdb->nomor;
                $viewData['ppdb_pesan'] = $editingPpdb->pesan_status;
                $viewData['ppdb_data'] = $editingPpdb->form_data ?? [];
                $viewData['ppdb_requirements'] = $editingPpdb->requirements_data ?? [];
            }
        } elseif (session()->has('check_result')) {
            $viewData['check_result'] = session('check_result');
            $viewData['ppdb_status'] = session('ppdb_status');
            $viewData['ppdb_pesan'] = session('ppdb_pesan');
            $viewData['ppdb_nomor'] = session('ppdb_nomor');
            $viewData['ppdb_data'] = session('ppdb_data', []);
            $viewData['ppdb_requirements'] = session('ppdb_requirements', []);
        }

        return view('pages.ppdb', $viewData);
    }

    public function store(Request $request)
    {
        $profile = SchoolProfile::first();
        if (!$profile || !$profile->ppdb_active) {
            return redirect()->route('ppdb.create')
                ->withErrors(['ppdb' => 'Mohon maaf, pendaftaran PPDB saat ini sedang ditutup.']);
        }

        // Verify edit mode upfront before relaxing file requirement validation
        $isEditing = $request->filled('edit_nomor');
        $existingPpdb = null;

        if ($isEditing) {
            $editNomor = strtoupper(trim((string) $request->input('edit_nomor')));
            $existingPpdb = Ppdb::where('nomor', $editNomor)->first();
            if (!$existingPpdb || $existingPpdb->status !== 'ditolak') {
                return redirect()->route('ppdb.create')
                    ->withErrors(['edit_nomor' => 'Data pendaftaran tidak ditemukan atau tidak dalam status ditolak untuk diperbaiki.']);
            }
        }

        // 1. Build dynamic validation rules
        $rules = [];

        $sections = FormSection::with(['fields' => function ($q) {
            $q->where('is_active', true)->orderBy('order_weight');
        }])->where('is_active', true)->orderBy('order_weight')->get();

        $messages = [
            'required' => ':attribute wajib diisi.',
            'file' => ':attribute harus berupa file yang valid.',
            'mimes' => ':attribute harus berformat: :values.',
            'max.file' => 'Ukuran :attribute tidak boleh lebih dari 5 MB.',
            'max.string' => ':attribute maksimal :max karakter.',
            'regex' => ':attribute hanya boleh berisi angka.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'in' => 'Pilihan :attribute tidak valid.',
            'string' => ':attribute tidak valid.',
        ];

        $customAttributes = [];
        $allowedFieldNames = [];

        foreach ($sections as $section) {
            foreach ($section->fields as $field) {
                $allowedFieldNames[] = $field->name;
                $rule = [$field->is_required ? 'required' : 'nullable'];

                if ($field->type === 'number') {
                    $rule[] = 'string';
                    $rule[] = 'max:50';
                    $rule[] = 'regex:/^[0-9]+$/';
                } elseif ($field->type === 'date') {
                    $rule[] = 'date';
                } elseif ($field->type === 'select') {
                    $rule[] = 'string';
                    if (is_array($field->options) && count($field->options) > 0) {
                        $rule[] = Rule::in($field->options);
                    }
                } elseif ($field->type === 'textarea') {
                    $rule[] = 'string';
                    $rule[] = 'max:2000';
                } else {
                    $rule[] = 'string';
                    $rule[] = 'max:500';
                }

                $rules['fields.' . $field->name] = $rule;
                $customAttributes['fields.' . $field->name] = $field->label;
            }
        }

        // Requirements validation (5 MB max, supports PDF + JPG/PNG/WEBP)
        $requirements = FormRequirement::orderBy('order_weight')->get();
        foreach ($requirements as $req) {
            $reqName = 'req_' . $req->id;
            $customAttributes[$reqName] = $req->name;

            $hasExistingFile = $isEditing
                && is_array($existingPpdb->requirements_data)
                && !empty($existingPpdb->requirements_data[$req->id]['file']);

            $reqRule = ($req->is_required && !$hasExistingFile && !$isEditing) ? 'required' : 'nullable';
            $rules[$reqName] = [$reqRule, 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];
        }

        $request->validate($rules, $messages, $customAttributes);

        // 2. Sanitize & allowlist submitted fields
        $rawFields = $request->input('fields', []);
        $formData = [];
        foreach ($allowedFieldNames as $fieldName) {
            if (array_key_exists($fieldName, $rawFields)) {
                $val = $rawFields[$fieldName];
                $formData[$fieldName] = is_string($val) ? trim($val) : $val;
            }
        }

        $reqData = [];
        if ($isEditing && is_array($existingPpdb->requirements_data)) {
            $reqData = $existingPpdb->requirements_data;
        }

        foreach ($requirements as $req) {
            $reqName = 'req_' . $req->id;
            if ($request->hasFile($reqName)) {
                if ($isEditing && isset($reqData[$req->id]['file'])) {
                    if (Storage::disk('public')->exists($reqData[$req->id]['file'])) {
                        Storage::disk('public')->delete($reqData[$req->id]['file']);
                    }
                }

                $uploadedFile = $request->file($reqName);
                $mime = (string) $uploadedFile->getMimeType();
                if (str_starts_with($mime, 'image/')) {
                    $path = ImageService::uploadAndConvertToWebp($uploadedFile, 'ppdb/requirements');
                } else {
                    $path = $uploadedFile->store('ppdb/requirements', 'public');
                }

                $reqData[$req->id] = [
                    'name' => $req->name,
                    'file' => $path,
                ];
            }
        }

        if ($isEditing) {
            $existingPpdb->update([
                'form_data' => $formData,
                'requirements_data' => $reqData,
                'status' => 'menunggu',
                'pesan_status' => null,
            ]);

            $nomor_pendaftaran = $existingPpdb->nomor;
        } else {
            // Generate collision-free Registration Number inside a transaction
            $nomor_pendaftaran = DB::transaction(function () use ($formData, $reqData) {
                $year = now()->year;
                $prefix = 'PPDB-' . $year . '-';

                $lastNomor = Ppdb::where('nomor', 'like', $prefix . '%')
                    ->lockForUpdate()
                    ->orderByDesc('nomor')
                    ->value('nomor');

                $nextNumber = $lastNomor
                    ? ((int) substr($lastNomor, strlen($prefix))) + 1
                    : 1;

                $nomor = $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
                while (Ppdb::where('nomor', $nomor)->exists()) {
                    $nextNumber++;
                    $nomor = $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
                }

                Ppdb::create([
                    'nomor' => $nomor,
                    'form_data' => $formData,
                    'requirements_data' => $reqData,
                ]);

                return $nomor;
            });
        }

        return redirect()->route('ppdb.create')->with([
            'success' => true,
            'is_edit' => $isEditing,
            'nomor_pendaftaran' => $nomor_pendaftaran,
        ]);
    }

    public function checkStatus(Request $request)
    {
        $request->validate([
            'nomor' => 'required|string|max:50',
        ], [
            'nomor.required' => 'Nomor pendaftaran wajib diisi.',
        ]);

        $nomor = strtoupper(trim((string) $request->input('nomor')));
        $ppdb = Ppdb::where('nomor', $nomor)->first();

        if ($ppdb) {
            return redirect()->route('ppdb.create')->with([
                'check_result' => true,
                'ppdb_status' => $ppdb->status,
                'ppdb_pesan' => $ppdb->pesan_status,
                'ppdb_nomor' => $ppdb->nomor,
                'ppdb_data' => $ppdb->form_data ?? [],
                'ppdb_requirements' => $ppdb->requirements_data ?? [],
            ]);
        }

        return redirect()->route('ppdb.create')
            ->withInput(['nomor' => $nomor])
            ->with('error_cek', 'Data dengan Nomor Pendaftaran "' . $nomor . '" tidak ditemukan. Pastikan format sesuai (contoh: PPDB-' . now()->year . '-0001).');
    }
}
