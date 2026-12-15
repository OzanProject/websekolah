<?php

namespace App\Imports;

use App\Models\Agenda;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AgendaImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $title = trim((string) ($row['title'] ?? $row['judul'] ?? ''));
        if ($title === '') {
            return null;
        }

        $date = trim((string) ($row['date'] ?? $row['tanggal'] ?? ''));
        $time = trim((string) ($row['time'] ?? $row['waktu'] ?? '08:00'));
        $location = trim((string) ($row['location'] ?? $row['lokasi'] ?? 'Sekolah'));

        return new Agenda([
            'title' => $title,
            'date' => $date !== '' ? $date : now()->format('Y-m-d'),
            'time' => $time !== '' ? $time : '08:00',
            'location' => $location !== '' ? $location : 'Sekolah',
        ]);
    }
}
