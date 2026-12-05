<?php

namespace App\Http\Requests\Anggota;

use App\Models\Anggota;

class UpdateAnggotaRequest extends AnggotaRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->anggota());
    }

    private function anggota(): Anggota
    {
        return $this->route('anggota');
    }

    protected function ignoreAnggotaId(): ?int
    {
        return $this->anggota()->id;
    }

    protected function ignoreUserId(): ?int
    {
        return $this->anggota()->user_id;
    }
}
