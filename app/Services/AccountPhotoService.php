<?php

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AccountPhotoService
{
    /** Folder penyimpanan per kolom foto akun. */
    private const DIRECTORIES = [
        'foto_path' => 'akun',
        'foto_ktp_path' => 'akun/ktp',
    ];

    /** Simpan foto dan data akun bersama; hapus foto baru jika data gagal disimpan. */
    public function persist(?UploadedFile $upload, ?string $oldPath, Closure $save): mixed
    {
        return $this->persistMany(
            ['foto_path' => $upload],
            ['foto_path' => $oldPath],
            fn (array $paths) => $save($paths['foto_path']),
        );
    }

    /**
     * Simpan beberapa foto akun (mis. foto profil dan foto KTP) bersama datanya.
     * Closure menerima path akhir tiap kolom: path baru bila diunggah, path lama bila tidak.
     *
     * @param  array<string, ?UploadedFile>  $uploads  kolom => file unggahan
     * @param  array<string, ?string>  $oldPaths  kolom => path lama
     * @param  Closure(array<string, ?string>): mixed  $save
     */
    public function persistMany(array $uploads, array $oldPaths, Closure $save): mixed
    {
        $stored = [];

        try {
            foreach ($uploads as $column => $upload) {
                if (! $upload) {
                    continue;
                }
                $path = $upload->store(self::DIRECTORIES[$column] ?? 'akun', 'local');
                if ($path === false) {
                    throw new RuntimeException('Foto akun gagal disimpan.');
                }
                $stored[$column] = $path;
            }

            $paths = [];
            foreach (array_keys($uploads + $oldPaths) as $column) {
                $paths[$column] = $stored[$column] ?? $oldPaths[$column] ?? null;
            }

            $result = DB::transaction(fn () => $save($paths));
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_values($stored));
            throw $exception;
        }

        $replaced = array_filter(array_map(
            fn (string $column) => $oldPaths[$column] ?? null,
            array_keys($stored),
        ));
        if ($replaced) {
            DB::afterCommit(fn () => Storage::disk('local')->delete(array_values($replaced)));
        }

        return $result;
    }
}
