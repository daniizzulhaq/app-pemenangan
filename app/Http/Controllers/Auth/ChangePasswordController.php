<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChangePasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.change-password', [
            'forced' => $request->user()->must_change_password,
        ]);
    }

    public function update(ChangePasswordRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ]);

        $logger->log(ActivityLogger::CHANGE_PASSWORD, "{$user->name} mengganti password", $user);

        return redirect()->route('dashboard')->with('success', 'Password berhasil diganti.');
    }
}
