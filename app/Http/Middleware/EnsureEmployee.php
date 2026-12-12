<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Hanya akun aktif yang terhubung ke data karyawan aktif yang bisa memakai aplikasi absen. */
class EnsureEmployee
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $employee = $user?->employee;

        if (! $user?->is_active || ! $employee?->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Akun ini belum terhubung ke data karyawan aktif. Hubungi HR.']);
        }

        $request->attributes->set('employee', $employee);

        return $next($request);
    }
}
