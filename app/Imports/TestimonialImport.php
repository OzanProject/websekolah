<?php

namespace App\Imports;

use App\Models\Testimonial;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TestimonialImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $name = trim((string) ($row['name'] ?? $row['nama'] ?? ''));
        if ($name === '') {
            return null;
        }

        $role = trim((string) ($row['role'] ?? $row['peran'] ?? 'Alumni'));
        $quote = trim((string) ($row['quote'] ?? $row['kutipan'] ?? 'Sekolah yang luar biasa!'));

        return new Testimonial([
            'name' => $name,
            'role' => $role !== '' ? $role : 'Alumni',
            'quote' => ['id' => $quote !== '' ? $quote : 'Sekolah yang luar biasa!'],
            'avatar_path' => null,
        ]);
    }
}
