<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class WilayahTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    use Exportable;

    public function headings(): array
    {
        return ['KECAMATAN', 'DESA', 'RT/RW', 'TPS'];
    }

    public function array(): array
    {
        return [
            ['Pemalang', 'Contoh Desa A', '01/01', '1'],
            ['Pemalang', 'Contoh Desa A', '01/02', '2'],
            ['Taman', 'Contoh Desa B', '02/03', '3'],
        ];
    }
}
