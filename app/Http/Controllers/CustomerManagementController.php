<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use App\Notifications\AccountStatusChanged;
use App\Services\AuditLogService;

class CustomerManagementController extends Controller
{
    public function index(): View
    {
        $customers = User::where('role', User::ROLE_USER)
            ->orderByRaw('CASE WHEN account_status = ? THEN 0 ELSE 1 END', [User::ACCOUNT_PENDING])
            ->latest()
            ->withCount('wasteTransactions')
            ->withCount('balanceWithdrawals')
            ->paginate(15);

        return view('admin.customers.index', [
            'customers' => $customers,
            'pendingCount' => User::where('role', User::ROLE_USER)
                ->where('account_status', User::ACCOUNT_PENDING)
                ->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'rt' => ['required', Rule::in(config('bank-sampah.rts', []))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'account_status' => ['required', Rule::in([
                User::ACCOUNT_PENDING,
                User::ACCOUNT_APPROVED,
                User::ACCOUNT_REJECTED,
            ])],
        ]);

        User::create([
            ...$validated,
            'role' => User::ROLE_USER,
        ]);

        return redirect()->route('admin.customers.index')->with('status', 'Akun nasabah berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_unless($user->role === User::ROLE_USER, 404);

        return view('admin.customers.edit', ['customer' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_USER, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'rt' => ['required', Rule::in(config('bank-sampah.rts', []))],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'account_status' => ['required', Rule::in([
                User::ACCOUNT_PENDING,
                User::ACCOUNT_APPROVED,
                User::ACCOUNT_REJECTED,
            ])],
        ]);

        if ($validated['password'] === null) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.customers.index')->with('status', 'Data nasabah berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_USER, 404);

        $deleted = DB::transaction(function () use ($user): bool {
            $customer = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($customer->wasteTransactions()->exists() || $customer->balanceWithdrawals()->exists()) {
                return false;
            }

            return (bool) $customer->delete();
        });

        if (! $deleted) {
            return back()->withErrors([
                'delete' => 'Akun tidak dapat dihapus karena memiliki riwayat setoran atau penarikan. Ubah status akun menjadi ditolak untuk menonaktifkannya tanpa menghapus riwayat.',
            ]);
        }

        return redirect()->route('admin.customers.index')->with('status', 'Akun nasabah berhasil dihapus.');
    }

    public function updateStatus(Request $request, User $user, string $status, AuditLogService $audit): RedirectResponse
    {
        DB::transaction(function () use ($user, $status): void {
            $customer = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            abort_unless($customer->role === User::ROLE_USER, 404);
            abort_unless($customer->account_status === User::ACCOUNT_PENDING, 409, 'Status akun ini sudah diproses.');

            $customer->update(['account_status' => $status]);
        });

            $customer = $user->fresh();
            $customer->notify(new AccountStatusChanged($status));
            if ($status === User::ACCOUNT_APPROVED && ! $customer->hasVerifiedEmail()) {
                $customer->sendEmailVerificationNotification();
            }
            $audit->record(
                'account.status_changed',
                $customer,
                ['account_status' => User::ACCOUNT_PENDING],
                ['account_status' => $status],
                $request->user(),
                $request,
            );

        $message = $status === User::ACCOUNT_APPROVED
            ? 'Akun nasabah disetujui. Nasabah sekarang dapat login.'
            : 'Pendaftaran nasabah ditolak.';

        return redirect()->route('admin.customers.index')->with('status', $message);
    }
}
