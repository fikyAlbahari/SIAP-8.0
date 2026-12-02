<?php

namespace App\Http\Controllers;

use App\Models\Siap_AkunUmkm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class Siap_UmkmAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('siap_umkm_auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = $request->email;

        $akun = Siap_AkunUmkm::with('umkm')
            ->where(function ($query) use ($loginInput) {
                $query->where('email', $loginInput)
                      ->orWhere('username', $loginInput);
            })
            ->first();

        if (!$akun || !Hash::check($request->password, $akun->password)) {
            return back()->withErrors([
                'email' => 'Email/username atau password salah.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put('umkm_id', $akun->umkm_id);

        if ($akun->umkm && $akun->umkm->status_verifikasi !== 'terverifikasi') {
            return redirect()->route('umkm.dashboard')
                ->with('info', 'Selamat datang! Akun Anda sedang dalam status menunggu verifikasi oleh Admin DISKOPERINDAG.');
        }

        return redirect()->route('umkm.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('umkm_id');
        $request->session()->regenerate();

        return redirect()->route('marketplace.index');
    }
}
