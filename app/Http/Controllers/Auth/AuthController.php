<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Models\Pegawai;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $identifier = trim($request->input('nip_nidn'));
        $throttleKey = Str::lower($identifier) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput($request->only('nip_nidn'))
                ->withErrors(['nip_nidn' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik."]);
        }

        // Cari user berdasarkan nip_nidn, atau nip/nidn pada tabel pegawai
        $user = User::where('nip_nidn', $identifier)->first();
        if (! $user) {
            $pegawai = Pegawai::where('nip', $identifier)->orWhere('nidn', $identifier)->first();
            $user = $pegawai?->user;
        }

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            AuditLoggerService::log('LOGIN_GAGAL', User::class, $user?->id, null, ['nip_nidn' => $identifier]);

            return back()
                ->withInput($request->only('nip_nidn'))
                ->withErrors(['nip_nidn' => 'NIP/NIDN atau kata sandi tidak sesuai.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('nip_nidn'))
                ->withErrors(['nip_nidn' => 'Akun Anda diblokir/nonaktif. Silakan hubungi BMSI atau LPSDM.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->update(['last_login_at' => now()]);
        AuditLoggerService::log('LOGIN_BERHASIL', User::class, $user->id, null, ['role' => $user->getRoleNames()->first()], $user->id);

        if ($user->must_change_password) {
            return redirect()->route('password.first.edit')
                ->with('warning', 'Selamat datang! Demi keamanan, Anda wajib mengganti kata sandi pada login pertama.');
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali, ' . $user->name . '.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        AuditLoggerService::log('LOGOUT', User::class, $userId, null, null, $userId);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }

    public function showFirstPasswordForm(): View|RedirectResponse
    {
        if (! Auth::user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.first-password');
    }

    public function updateFirstPassword(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update([
            'password' => Hash::make($request->input('password')),
            'must_change_password' => false,
        ]);

        AuditLoggerService::log('GANTI_PASSWORD_PERTAMA', User::class, $user->id);

        return redirect()->route('dashboard')
            ->with('success', 'Kata sandi baru berhasil disimpan. Akun Anda kini aktif sepenuhnya.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetToken(Request $request): RedirectResponse
    {
        $request->validate([
            'nip_nidn' => ['required', 'string'],
            'email' => ['required', 'email'],
        ], [
            'nip_nidn.required' => 'NIP atau NIDN wajib diisi.',
            'email.required' => 'Email institusi wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $user = User::where('nip_nidn', $request->nip_nidn)
            ->where('email', $request->email)
            ->first();

        if (! $user) {
            return back()->withErrors(['nip_nidn' => 'Kombinasi NIP/NIDN dan email institusi tidak ditemukan.']);
        }

        $token = Str::random(32);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        AuditLoggerService::log('PERMINTAAN_RESET_PASSWORD', User::class, $user->id);

        // Karena mode pengembangan lokal (MAIL_MAILER=log), tampilkan tautan reset secara aman di halaman konfirmasi
        return redirect()->route('password.reset.form', ['token' => $token, 'email' => $user->email])
            ->with('success', 'Verifikasi identitas berhasil. Silakan buat kata sandi baru Anda.');
    }

    public function showResetForm(Request $request): View
    {
        return view('auth.reset-password', [
            'token' => $request->query('token', ''),
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();
        if (! $record || ! Hash::check($request->token, $record->token)) {
            return back()->withErrors(['email' => 'Token reset kata sandi tidak valid atau sudah kedaluwarsa.']);
        }

        $user = User::where('email', $request->email)->firstOrFail();
        $user->update([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();
        AuditLoggerService::log('RESET_PASSWORD_BERHASIL', User::class, $user->id, null, null, $user->id);

        return redirect()->route('login')
            ->with('success', 'Kata sandi berhasil direset. Silakan masuk dengan kata sandi baru Anda.');
    }
}
