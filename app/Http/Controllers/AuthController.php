<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AturanAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    // ===== DAFTAR (pelanggan) =====

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'name'  => AturanAkun::rapikanNama($request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        // Aturan nama/username/email/password: lihat App\Support\AturanAkun
        $data = $request->validate([
            'name'     => AturanAkun::nama(),
            'username' => [...AturanAkun::username(), 'unique:users,username'],
            'email'    => [...AturanAkun::email(), 'unique:users,email'],
            'password' => AturanAkun::password(),
            'setuju'   => ['accepted'],
        ], AturanAkun::pesan() + [
            'setuju.accepted' => 'Kamu harus menyetujui Syarat & Ketentuan.',
        ]);

        unset($data['setuju']);
        $data['role'] = 'pelanggan'; // role TIDAK diambil dari form, supaya orang tidak bisa daftar sebagai admin

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', 'Akun berhasil dibuat. Selamat datang!');
    }

    // ===== MASUK (pelanggan) =====

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Hanya akun pelanggan yang boleh masuk lewat form ini.
        if (! Auth::attempt([...$credentials, 'role' => 'pelanggan'], $request->boolean('remember'))) {
            return back()
                ->withErrors(['username' => 'Username atau password salah.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    // ===== MASUK (admin & owner) =====

    public function showAdminLogin(): View
    {
        return view('auth.admin-login');
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'role'     => ['required', 'in:admin,owner'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['username' => 'Username, password, atau role salah.'])
                ->onlyInput('username', 'role');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    // ===== KELUAR =====
    public function logout(Request $request): RedirectResponse
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $staff = $user?->isStaff();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($staff ? 'admin.login' : 'home');
    }
}