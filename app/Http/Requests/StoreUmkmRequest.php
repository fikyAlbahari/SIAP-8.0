<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUmkmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_usaha' => 'required|string|max:255',
            'nama_pemilik' => 'required|string|max:255',
            'no_hp' => 'required|string|max:20',
            'alamat' => 'required|string',
            'kecamatan' => 'required|in:Pemenang,Tanjung,Gangga,Kayangan,Bayan',
            'sektor_usaha' => 'required|in:Kuliner,Kerajinan,Tenun,Perikanan,Pertanian,Peternakan,Mutiara,Pariwisata,Lainnya',
            'website' => 'nullable|url|max:255',
            'medsos_facebook' => 'nullable|string|max:255',
            'medsos_instagram' => 'nullable|string|max:255',
            'medsos_path' => 'nullable|string|max:255',
            'medsos_twitter' => 'nullable|string|max:255',
            'medsos_threads' => 'nullable|string|max:255',
            'medsos_lainnya' => 'nullable|string|max:255',
            'foto' => 'required|image|mimes:jpeg,png,jpg|max:800',
            'status_verifikasi' => 'nullable|in:belum diverifikasi,terverifikasi',
            // Akun Login
            'email' => 'required|email|max:255|unique:akun_umkm,email',
            'username' => 'nullable|string|min:3|max:255|unique:akun_umkm,username',
            'password' => 'required|string|min:8|confirmed',
        ];
    }
}
