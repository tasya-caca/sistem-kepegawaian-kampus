<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActiveAndPasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['nip_nidn' => 'Akun Anda telah diblokir atau dinonaktifkan. Hubungi BMSI atau LPSDM.']);
            }

            if ($user->must_change_password && ! $request->routeIs('password.first.*') && ! $request->routeIs('logout')) {
                return redirect()->route('password.first.edit')
                    ->with('warning', 'Untuk keamanan akun, Anda wajib mengganti kata sandi pada login pertama.');
            }
        }

        return $next($request);
    }
}
