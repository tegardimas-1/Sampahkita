<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BalanceLedgerController extends Controller
{
    public function index(Request $request): View
    {
        return $this->show($request->user());
    }

    public function forCustomer(User $user): View
    {
        abort_unless($user->role === User::ROLE_USER, 404);

        return $this->show($user);
    }

    private function show(User $user): View
    {
        return view('balance.entries', [
            'customer' => $user,
            'entries' => $user->balanceEntries()
                ->with('actor')
                ->latest()
                ->paginate(20),
            'isAdminView' => auth()->user()->isAdmin(),
        ]);
    }
}
