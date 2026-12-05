<?php

namespace App\Http\Controllers;

use App\Actions\Akun\ToggleUserActiveAction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AkunStatusController extends Controller
{
    public function __invoke(Request $request, User $akun, ToggleUserActiveAction $action): RedirectResponse
    {
        $this->authorize('toggleActive', $akun);

        $active = ! $akun->is_active;
        $action->execute($akun, $active);

        return back()->with('success', "Akun {$akun->name} berhasil ".($active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}
