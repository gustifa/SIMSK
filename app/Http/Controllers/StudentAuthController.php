<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class StudentAuthController extends Controller
{
    public function showLogin()
    {
        return Inertia::render('Portal/Login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login_id' => 'required|string',
            'password' => 'required|string',
        ]);

        // Otomatis tambahkan @siswa.smk.sch.id jika siswa hanya mengetik NISN/NIS
        $email = str_contains($request->login_id, '@')
            ? $request->login_id
            : trim($request->login_id) . '@siswa.smk.sch.id';

        if (! Auth::attempt(['email' => $email, 'password' => $request->password], true)) {
            return back()->withErrors([
                'login_id' => 'NISN/Email atau kata sandi tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();

        // Jika bukan role siswa (misal admin/guru), arahkan ke panel /admin
        if (! $request->user()->hasRole('siswa')) {
            return redirect('/admin');
        }

        return redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}