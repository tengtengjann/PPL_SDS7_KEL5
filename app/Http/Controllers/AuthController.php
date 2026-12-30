<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function showLogin(): View
    {
        return view('pages.login');
    }

    /**
     * Memproses autentikasi login pengguna (Mahasiswa / Admin SRE).
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
                ->onlyInput('email');
        }

        // Regenerasi session untuk mencegah session fixation
        $request->session()->regenerate();

        $user = Auth::user();
        $intended = $request->session()->pull('url.intended');

        if ($user->isSreAdmin()) {
            // Arahkan Admin SRE ke dashboard Admin SRE (atau halaman intended jika valid)
            if ($intended) {
                return redirect()->to($intended)
                    ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
            }

            return redirect()->route('admin.materials.index')
                ->with('success', 'Selamat datang kembali di Panel Organisasi SRE, ' . $user->name . '!');
        }

        // Mahasiswa diarahkan ke dashboard Mahasiswa (Beranda), jangan arahkan ke halaman admin
        if ($intended && !str_contains($intended, '/admin')) {
            return redirect()->to($intended)
                ->with('success', 'Selamat datang kembali di EnergiKita, ' . $user->name . '!');
        }

        return redirect()->route('home')
            ->with('success', 'Selamat datang kembali di EnergiKita, ' . $user->name . '!');
    }

    /**
     * Menampilkan halaman registrasi akun Mahasiswa.
     */
    public function showRegister(): View
    {
        return view('pages.register');
    }

    /**
     * Memproses registrasi publik — hanya membuat akun dengan role 'mahasiswa'.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:30', 'unique:users,nim'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'nim.max' => 'NIM maksimal 30 karakter.',
            'nim.unique' => 'NIM sudah terdaftar pada akun lain.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar. Silakan gunakan email lain atau masuk.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        // Registrasi publik HANYA boleh membuat akun Mahasiswa (abaikan role/xp dari frontend)
        $nim = isset($validated['nim']) ? trim($validated['nim']) : null;

        $user = User::create([
            'name' => trim($validated['name']),
            'nim' => $nim !== '' ? $nim : null,
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'mahasiswa',
            'xp' => 0,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')
            ->with('success', 'Registrasi berhasil! Selamat datang di EnergiKita, ' . $user->name . '!');
    }

    /**
     * Mengakhiri sesi pengguna dengan aman (Logout).
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('info', 'Anda telah keluar dari akun.');
    }
}
