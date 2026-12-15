<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use App\Models\OtpCode;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'rts' => config('bank-sampah.rts', []),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->validateCaptcha($request);

        if (! Auth::validate($credentials)) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ])->onlyInput('email');
        }

        $user = User::where('email', $credentials['email'])->firstOrFail();

        if ($user->account_status !== User::ACCOUNT_APPROVED) {
            $message = $user->account_status === User::ACCOUNT_PENDING
                ? 'Akun Anda masih menunggu persetujuan admin.'
                : 'Pendaftaran akun Anda tidak disetujui. Hubungi admin untuk informasi lebih lanjut.';

            return back()->withErrors(['email' => $message])->onlyInput('email');
        }

        if ($user->isAdmin() && $user->two_factor_enabled) {
            $code = (string) random_int(100000, 999999);
            OtpCode::where('user_id', $user->id)
                ->where('purpose', 'admin-2fa')
                ->whereNull('used_at')
                ->update(['used_at' => now()]);
            OtpCode::create([
                'user_id' => $user->id,
                'purpose' => 'admin-2fa',
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(10),
            ]);
            $request->session()->put('two_factor_user_id', $user->id);
            $request->session()->put('two_factor_intended', $request->input('redirect', route('dashboard')));
            $user->notify(new OtpCodeNotification($code, 'admin-2fa'));

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $request): RedirectResponse
    {
        $this->validateCaptcha($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'rt' => ['required', Rule::in(config('bank-sampah.rts', []))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            ...$validated,
            'role' => User::ROLE_USER,
            'account_status' => User::ACCOUNT_PENDING,
        ]);

        $user->sendEmailVerificationNotification();

        return redirect()->route('login')->with(
            'status',
            'Pendaftaran berhasil. Silakan masuk setelah admin menyetujui akun Anda.'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari akun.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', 'Tautan reset kata sandi telah dikirim jika email terdaftar.')
            : back()->withErrors(['email' => 'Email tidak dapat digunakan untuk reset kata sandi.']);
    }

    public function showResetPassword(string $token, Request $request): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $credentials,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui.')
            : back()->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
    }

    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('two_factor_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor');
    }

    public function verifyTwoFactor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $userId = (int) $request->session()->pull('two_factor_user_id');
        $intended = (string) $request->session()->pull('two_factor_intended', route('dashboard'));
        $user = User::find($userId);

        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi verifikasi tidak valid.']);
        }

        $otp = OtpCode::where('user_id', $user->id)
            ->where('purpose', 'admin-2fa')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $otp || ! Hash::check($validated['code'], $otp->code_hash)) {
            $request->session()->put('two_factor_user_id', $user->id);
            $request->session()->put('two_factor_intended', $intended);
            return back()->withErrors(['code' => 'Kode verifikasi tidak valid atau sudah kedaluwarsa.']);
        }

        $otp->update(['used_at' => now()]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to($intended);
    }

    public function showEmailVerification(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : view('auth.verify-email');
    }

    public function resendEmailVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Tautan verifikasi baru telah dikirim.');
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Tautan verifikasi tidak valid atau sudah kedaluwarsa.');
        }

        if ($request->route('id') !== (string) $request->user()->getKey()) {
            abort(403, 'Tautan verifikasi tidak sesuai dengan akun.');
        }

        $expectedHash = sha1($request->user()->getEmailForVerification());
        if (! hash_equals($expectedHash, (string) $request->route('hash'))) {
            abort(403, 'Tautan verifikasi tidak sesuai dengan email akun.');
        }

        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->markEmailAsVerified();
        }

        return redirect()->route('dashboard')->with('status', 'Email berhasil diverifikasi.');
    }

    private function validateCaptcha(Request $request): void
    {
        $secret = config('services.captcha.turnstile_secret_key');
        if (! is_string($secret) || $secret === '') {
            return;
        }

        $token = (string) $request->input('cf-turnstile-response', '');
        $response = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $request->ip(),
        ]);

        if (! $response->successful() || ($response->json('success') !== true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'captcha' => 'Verifikasi keamanan gagal. Silakan coba lagi.',
            ]);
        }
    }
}
