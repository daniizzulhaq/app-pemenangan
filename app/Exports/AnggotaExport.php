<?php

namespace App\Exports;

use App\Models\Anggota;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export anggota sesuai filter & cakupan wilayah user.
 * FromQuery membaca data per chunk (config excel.exports.chunk_size), tidak dimuat semua ke memori.
 * StringValueBinder menjaga NIK, no HP, dan nomor rekening tetap teks.
 */
class AnggotaExport extends StringValueBinder implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    use Exportable;

    private int $nomor = 0;

    /** @param array<string, mixed> $filters */
    public function __construct(
        private readonly User $user,
        private readonly array $filters = [],
    ) {}

    public function query(): Builder
    {
        return Anggota::query()
            ->visibleTo($this->user)
            ->filterWilayah($this->filters)
            ->search($this->filters['q'] ?? null)
            ->with(['kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama,no_tps', 'inputBy:id,name'])
            ->orderBy('anggotas.id');
    }

    public function headings(): array
    {
        return ['No', 'NIK', 'Nama', 'Tanggal Lahir', 'Alamat', 'No HP', 'Bank / E-Wallet', 'No Rekening', 'Kecamatan', 'Desa', 'RT/TPS', 'Diinput Oleh', 'Tanggal Input', 'RT', 'RW', 'TPS'];
    }

    /** @param Anggota $row */
    public function map(mixed $row): array
    {
        return [
            ++$this->nomor,
            $row->nik,
            $row->nama,
            $row->tanggal_lahir?->format('d-m-Y'),
            $row->alamat,
            $row->no_hp,
            $row->bank_ewallet,
            $row->no_rekening,
            $row->kecamatan?->nama,
            $row->desa?->nama,
            $row->rt?->nama,
            $row->inputBy?->name,
            $row->created_at?->format('d-m-Y H:i'),
            $row->no_rt,
            $row->no_rw,
            $row->tps,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
