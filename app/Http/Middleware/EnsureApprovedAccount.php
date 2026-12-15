<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User
            && $user->role === User::ROLE_USER
            && $user->account_status !== User::ACCOUNT_APPROVED) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => $user->account_status === User::ACCOUNT_PENDING
                    ? 'Akun Anda masih menunggu persetujuan admin.'
                    : 'Akun Anda telah ditolak atau dinonaktifkan. Hubungi admin.',
            ]);
        }

        return $next($request);
    }
}
