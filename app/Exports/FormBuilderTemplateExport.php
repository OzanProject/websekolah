<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class FormBuilderTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'bagian',
            'label_kolom',
            'keterangan',
            'tipe',
            'wajib',
            'opsi',
        ];
    }

    public function array(): array
    {
        return [
            ['Data Pribadi', 'Nama Lengkap', 'Sesuai akta kelahiran / ijazah', 'text', 'Y', ''],
            ['Data Pribadi', 'Jenis Kelamin', '', 'select', 'Y', 'Laki-laki, Perempuan'],
            ['Data Pribadi', 'Tanggal Lahir', '', 'date', 'Y', ''],
            ['Data Orang Tua', 'No. HP Orang Tua', 'Aktif WhatsApp', 'number', 'Y', ''],
        ];
    }
}
