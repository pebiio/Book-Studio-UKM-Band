<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($credentials['email']))->first();

        if (!$user) {
            return back()->withErrors(['email' => 'Email tidak terdaftar sebagai anggota UKM Band BINUS.'])->onlyInput('email');
        }

        if ($user->account_status !== 'ACTIVE') {
            return back()->withErrors(['email' => 'Akun Anda berstatus INACTIVE dan tidak dapat login.'])->onlyInput('email');
        }

        if (!Auth::attempt(['email' => $user->email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()->withErrors(['password' => 'Password salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);
        ActivityLog::record($user, 'LOGIN', "Login berhasil ke sistem ({$user->email}).");

        return match ($user->role) {
            'ADMIN' => redirect()->route('admin.dashboard'),
            'STAFF' => redirect()->route('staff.dashboard'),
            default => redirect()->route('bookings.index'),
        };
    }

    public function logout(Request $request)
    {
        ActivityLog::record($request->user(), 'LOGOUT', 'Keluar dari sistem.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
