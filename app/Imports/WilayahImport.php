<?php

namespace App\Imports;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Rt;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import wilayah dari Excel dengan kolom: kecamatan | desa | rt
 * Kolom desa & rt boleh kosong. Data yang sudah ada tidak diduplikasi.
 */
class WilayahImport implements SkipsEmptyRows, ToCollection, WithChunkReading, WithHeadingRow
{
    /** @var array{kecamatan: int, desa: int, rt: int, dilewati: int} */
    public array $created = ['kecamatan' => 0, 'desa' => 0, 'rt' => 0, 'dilewati' => 0];

    /** @var array<string, int> cache id agar tidak query berulang */
    private array $kecamatanIds = [];

    /** @var array<string, int> */
    private array $desaIds = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $kecamatan = $this->clean($row['kecamatan'] ?? null);
            $desa = $this->clean($row['desa'] ?? null);
            $rt = $this->clean($row['rt'] ?? $row['rt_tps'] ?? $row['tps'] ?? null);

            if (! $kecamatan) {
                $this->created['dilewati']++;

                continue;
            }

            $kecamatanId = $this->kecamatanId($kecamatan);

            if (! $desa) {
                continue;
            }

            $desaId = $this->desaId($kecamatanId, $desa);

            if ($rt) {
                $model = Rt::firstOrCreate(['desa_id' => $desaId, 'nama' => $rt]);
                $this->created['rt'] += (int) $model->wasRecentlyCreated;
            }
        }
    }

    public function chunkSize(): int
    {
        return 500;
    }

    private function kecamatanId(string $nama): int
    {
        $key = mb_strtolower($nama);

        if (! isset($this->kecamatanIds[$key])) {
            $model = Kecamatan::firstOrCreate(['nama' => $nama]);
            $this->created['kecamatan'] += (int) $model->wasRecentlyCreated;
            $this->kecamatanIds[$key] = $model->id;
        }

        return $this->kecamatanIds[$key];
    }

    private function desaId(int $kecamatanId, string $nama): int
    {
        $key = $kecamatanId.'|'.mb_strtolower($nama);

        if (! isset($this->desaIds[$key])) {
            $model = Desa::firstOrCreate(['kecamatan_id' => $kecamatanId, 'nama' => $nama]);
            $this->created['desa'] += (int) $model->wasRecentlyCreated;
            $this->desaIds[$key] = $model->id;
        }

        return $this->desaIds[$key];
    }

    private function clean(mixed $value): ?string
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));

        return $value === '' ? null : mb_substr($value, 0, 100);
    }
}
