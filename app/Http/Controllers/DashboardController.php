<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasRoleEnum(Role::Anggota)) {
            return redirect()->route('profil');
        }

        $filters = $request->validate([
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'desa_id' => ['nullable', 'integer', 'exists:desas,id'],
            'rt_id' => ['nullable', 'integer', 'exists:rts,id'],
        ]);

        return view('dashboard.index', $dashboard->build($user, $filters));
    }
}
