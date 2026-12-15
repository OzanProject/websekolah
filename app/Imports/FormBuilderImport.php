<?php

namespace App\Imports;

use App\Models\FormField;
use App\Models\FormSection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class FormBuilderImport implements ToModel, WithHeadingRow
{
    private const ALLOWED_TYPES = ['text', 'number', 'date', 'select', 'textarea'];

    public function model(array $row)
    {
        $sectionName = trim((string) ($row['bagian'] ?? $row['section'] ?? ''));
        $label = trim((string) ($row['label_kolom'] ?? $row['label'] ?? ''));

        if ($sectionName === '' || $label === '') {
            return null;
        }

        $section = FormSection::where('name', $sectionName)->first();
        if (!$section) {
            $maxSectionOrder = FormSection::max('order_weight') ?? 0;
            $section = FormSection::create([
                'name' => $sectionName,
                'order_weight' => $maxSectionOrder + 1,
                'is_active' => true,
            ]);
        }

        $rawType = strtolower(trim((string) ($row['tipe'] ?? $row['type'] ?? 'text')));
        $type = in_array($rawType, self::ALLOWED_TYPES, true) ? $rawType : 'text';

        $rawRequired = strtoupper(trim((string) ($row['wajib'] ?? $row['required'] ?? 'Y')));
        $isRequired = in_array($rawRequired, ['Y', 'YA', 'YES', '1', 'TRUE'], true);

        $options = null;
        $rawOptions = trim((string) ($row['opsi'] ?? $row['options'] ?? ''));
        if ($type === 'select' && $rawOptions !== '') {
            $options = array_values(array_filter(array_map('trim', explode(',', $rawOptions)), fn ($v) => $v !== ''));
        }

        $maxFieldOrder = FormField::where('form_section_id', $section->id)->max('order_weight') ?? 0;

        return new FormField([
            'form_section_id' => $section->id,
            'label' => $label,
            'name' => Str::slug($label, '_') . '_' . Str::random(4),
            'help_text' => trim((string) ($row['keterangan'] ?? $row['help_text'] ?? '')) ?: null,
            'type' => $type,
            'options' => $options,
            'is_required' => $isRequired,
            'is_featured' => false,
            'is_active' => true,
            'order_weight' => $maxFieldOrder + 1,
        ]);
    }
}
