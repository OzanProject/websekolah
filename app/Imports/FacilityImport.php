<?php

namespace App\Imports;

use App\Models\Facility;
use App\Support\IconHelper;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class FacilityImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $title = trim((string) ($row['title'] ?? $row['nama'] ?? $row['judul'] ?? ''));

        if ($title === '') {
            return null;
        }

        $description = trim((string) ($row['description'] ?? $row['deskripsi'] ?? ''));
        $rawIcon = trim((string) ($row['icon'] ?? $row['ikon'] ?? ''));

        return new Facility([
            'title'       => ['id' => $title],
            'description' => $description !== '' ? ['id' => $description] : null,
            'icon'        => IconHelper::lucideSlug($rawIcon, 'building-2'),
            'image_path'  => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=800&q=80',
        ]);
    }
}
