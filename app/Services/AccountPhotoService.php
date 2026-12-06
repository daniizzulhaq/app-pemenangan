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
    /** Simpan foto dan data akun bersama; hapus foto baru jika data gagal disimpan. */
    public function persist(?UploadedFile $upload, ?string $oldPath, Closure $save): mixed
    {
        $path = $upload?->store('akun', 'local');
        if ($path === false) {
            throw new RuntimeException('Foto akun gagal disimpan.');
        }

        try {
            $result = DB::transaction(fn () => $save($path ?? $oldPath));
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        if ($path && $oldPath) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($oldPath));
        }

        return $result;
    }
}
