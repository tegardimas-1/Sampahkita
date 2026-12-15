<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountSecurityController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.security', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }

    public function updatePin(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === User::ROLE_USER, 403);

        $validated = $request->validate([
            'withdrawal_pin' => ['required', 'digits:6', 'confirmed'],
        ]);

        $request->user()->update([
            'withdrawal_pin' => Hash::make($validated['withdrawal_pin']),
        ]);

        return back()->with('status', 'PIN penarikan berhasil diperbarui.');
    }

    public function toggleTwoFactor(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $request->user()->update([
            'two_factor_enabled' => ! $request->user()->two_factor_enabled,
        ]);

        return back()->with(
            'status',
            $request->user()->two_factor_enabled
                ? 'Verifikasi dua langkah admin diaktifkan.'
                : 'Verifikasi dua langkah admin dinonaktifkan.'
        );
    }
}
