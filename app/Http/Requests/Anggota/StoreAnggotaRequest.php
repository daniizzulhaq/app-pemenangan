<?php

namespace App\Http\Requests\Anggota;

use App\Models\Anggota;

class StoreAnggotaRequest extends AnggotaRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Anggota::class);
    }

    protected function ignoreAnggotaId(): ?int
    {
        return null;
    }

    protected function ignoreUserId(): ?int
    {
        return null;
    }
}
