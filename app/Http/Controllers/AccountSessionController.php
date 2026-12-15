<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountSessionController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = collect(DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get());

        return view('account.sessions', [
            'sessions' => $sessions,
            'currentSessionId' => $request->session()->getId(),
        ]);
    }

    public function destroy(Request $request, string $session): RedirectResponse
    {
        if ($session === $request->session()->getId()) {
            return back()->withErrors(['session' => 'Sesi aktif saat ini tidak dapat dihentikan dari daftar ini. Gunakan Keluar.']);
        }

        $deleted = DB::table('sessions')
            ->where('id', $session)
            ->where('user_id', $request->user()->id)
            ->delete();

        return $deleted
            ? back()->with('status', 'Sesi perangkat berhasil dihentikan.')
            : back()->withErrors(['session' => 'Sesi tidak ditemukan.']);
    }
}
