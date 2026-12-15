<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FormBuilderTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\FormBuilderImport;
use App\Models\FormField;
use App\Models\FormRequirement;
use App\Models\FormSection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class FormBuilderController extends Controller
{
    // === SECTIONS ===

    public function storeSection(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        $maxOrder = FormSection::max('order_weight') ?? 0;

        FormSection::create([
            'name' => $request->name,
            'order_weight' => $maxOrder + 1,
            'is_active' => true,
        ]);

        return back()->with('success', 'Bagian baru berhasil ditambahkan.');
    }

    public function updateSection(Request $request, FormSection $section)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'order_weight' => 'required|integer|min:0',
        ]);

        $section->update([
            'name' => $request->name,
            'order_weight' => $request->order_weight,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Bagian berhasil diperbarui.');
    }

    public function destroySection(FormSection $section)
    {
        $section->delete();
        return back()->with('success', 'Bagian beserta isinya berhasil dihapus.');
    }

    public function duplicateSection(FormSection $section)
    {
        $newSection = $section->replicate();
        $newSection->name = $section->name . ' (Copy)';
        $maxOrder = FormSection::max('order_weight') ?? 0;
        $newSection->order_weight = $maxOrder + 1;
        $newSection->save();

        foreach ($section->fields as $field) {
            $newField = $field->replicate();
            $newField->form_section_id = $newSection->id;
            $newField->name = $field->name . '_' . Str::random(4);
            $newField->save();
        }

        return back()->with('success', 'Bagian berhasil diduplikat.');
    }

    // === FIELDS ===

    public function storeField(Request $request)
    {
        $request->validate([
            'form_section_id' => 'required|exists:form_sections,id',
            'label' => 'required|string|max:255',
            'help_text' => 'nullable|string|max:500',
            'type' => 'required|string|in:text,number,date,select,textarea',
            'options' => 'nullable|string|max:1000',
        ]);

        $maxOrder = FormField::where('form_section_id', $request->form_section_id)->max('order_weight') ?? 0;

        $options = null;
        if ($request->type === 'select' && !empty($request->options)) {
            $options = array_values(array_filter(array_map('trim', explode(',', $request->options)), fn ($v) => $v !== ''));
        }

        FormField::create([
            'form_section_id' => $request->form_section_id,
            'label' => $request->label,
            'name' => Str::slug($request->label, '_') . '_' . Str::random(4),
            'help_text' => $request->help_text,
            'type' => $request->type,
            'options' => $options,
            'is_required' => $request->boolean('is_required'),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => true,
            'order_weight' => $maxOrder + 1,
        ]);

        return back()->with('success', 'Kolom baru berhasil ditambahkan.');
    }

    public function updateField(Request $request, FormField $field)
    {
        $request->validate([
            'label' => 'required|string|max:255',
            'help_text' => 'nullable|string|max:500',
            'type' => 'required|string|in:text,number,date,select,textarea',
            'order_weight' => 'required|integer|min:0',
            'options' => 'nullable|string|max:1000',
        ]);

        $options = null;
        if ($request->type === 'select' && !empty($request->options)) {
            $options = array_values(array_filter(array_map('trim', explode(',', $request->options)), fn ($v) => $v !== ''));
        }

        $field->update([
            'label' => $request->label,
            'help_text' => $request->help_text,
            'type' => $request->type,
            'options' => $options,
            'order_weight' => $request->order_weight,
            'is_required' => $request->boolean('is_required'),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return back()->with('success', 'Kolom berhasil diperbarui.');
    }

    public function destroyField(FormField $field)
    {
        $field->delete();
        return back()->with('success', 'Kolom berhasil dihapus.');
    }

    // === REQUIREMENTS ===

    public function storeRequirement(Request $request)
    {
        $request->validate(['name' => 'required|string|max:1000']);

        $names = explode(',', $request->name);
        $maxOrder = FormRequirement::max('order_weight') ?? 0;

        foreach ($names as $name) {
            $name = trim($name);
            if ($name !== '') {
                $maxOrder++;
                FormRequirement::create([
                    'name' => $name,
                    'is_required' => $request->boolean('is_required'),
                    'order_weight' => $maxOrder,
                ]);
            }
        }

        return back()->with('success', 'Syarat dokumen berhasil ditambahkan.');
    }

    public function updateRequirement(Request $request, FormRequirement $requirement)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'order_weight' => 'required|integer|min:0',
        ]);

        $requirement->update([
            'name' => $request->name,
            'order_weight' => $request->order_weight,
            'is_required' => $request->boolean('is_required'),
        ]);

        return back()->with('success', 'Syarat dokumen berhasil diperbarui.');
    }

    public function destroyRequirement(FormRequirement $requirement)
    {
        $requirement->delete();
        return back()->with('success', 'Syarat dokumen berhasil dihapus.');
    }

    // === EXCEL IMPORT & TEMPLATE ===

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            Excel::import(new FormBuilderImport, $request->file('file'));
            return back()->with('success', 'Struktur formulir berhasil diimpor dari Excel.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Terjadi kesalahan saat mengimpor: ' . $e->getMessage());
        }
    }

    public function template()
    {
        return Excel::download(new FormBuilderTemplateExport, 'Template_Struktur_Form_PPDB.xlsx');
    }
}
