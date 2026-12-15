<?php

namespace App\Imports;

use App\Models\Program;
use App\Support\IconHelper;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProgramImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $title = trim((string) ($row['title'] ?? $row['judul'] ?? ''));

        // Abaikan baris kosong (mendukung header Bahasa Inggris maupun Indonesia)
        if ($title === '') {
            return null;
        }

        $description = trim((string) ($row['description'] ?? $row['deskripsi'] ?? '-'));
        $rawIcon = trim((string) ($row['icon'] ?? $row['ikon'] ?? ''));

        return new Program([
            'title'       => ['id' => $title],
            'description' => ['id' => $description !== '' ? $description : '-'],
            'icon'        => IconHelper::lucideSlug($rawIcon, 'book-open'),
        ]);
    }
}
