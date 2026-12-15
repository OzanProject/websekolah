<?php

namespace App\Imports;

use App\Models\Gallery;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class GalleryImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $title = trim((string) ($row['title'] ?? $row['judul'] ?? $row['nama'] ?? ''));
        if ($title === '') {
            return null;
        }

        return new Gallery([
            'title' => ['id' => $title],
            'image_path' => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644',
        ]);
    }
}
