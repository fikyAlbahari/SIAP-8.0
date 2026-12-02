<?php

namespace App\Http\Controllers;

use App\Models\Siap_Umkm;
use App\Models\Siap_AkunUmkm;
use App\Models\Siap_Mitra;
use Illuminate\Http\Request;
use App\Http\Requests\StoreUmkmRequest;
use App\Http\Requests\UpdateUmkmRequest;
use App\Mail\Siap_UmkmTerverifikasiMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Siap_UmkmController extends Controller
{
    public function index(Request $request)
    {
        $query = Siap_Umkm::query()->withCount('produks');

        if ($request->filled('status')) {
            if ($request->status === 'terverifikasi') {
                $query->where('status_verifikasi', 'terverifikasi');
            } elseif ($request->status === 'menunggu' || $request->status === 'belum_diverifikasi') {
                $query->where('status_verifikasi', '!=', 'terverifikasi');
            }
        }

        if ($request->filled('kecamatan') && $request->kecamatan !== 'Semua') {
            $query->where('kecamatan', $request->kecamatan);
        }

        if ($request->filled('sektor') && $request->sektor !== 'Semua') {
            $query->where('sektor_usaha', $request->sektor);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_usaha', 'like', "%{$search}%")
                  ->orWhere('nama_pemilik', 'like', "%{$search}%")
                  ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        $umkms = $query->latest()->paginate(10)->withQueryString();

        $totalSemua = Siap_Umkm::count();
        $totalTerverifikasi = Siap_Umkm::where('status_verifikasi', 'terverifikasi')->count();
        $totalMenunggu = Siap_Umkm::where('status_verifikasi', '!=', 'terverifikasi')->count();
        $totalProdukMenunggu = \App\Models\Siap_Produk::where('status_verifikasi', '!=', 'terverifikasi')->count();

        return view('siap_umkm.index', compact('umkms', 'totalSemua', 'totalTerverifikasi', 'totalMenunggu', 'totalProdukMenunggu'));
    }

    public function export(Request $request)
    {
        $query = Siap_Umkm::query()->withCount('produks');

        // Filter status verifikasi: Default adalah UMKM yang belum diverifikasi (menunggu verifikasi)
        $status = $request->get('status', 'menunggu');

        if ($status === 'terverifikasi') {
            $query->where('status_verifikasi', 'terverifikasi');
        } elseif ($status === 'all' || $status === 'semua') {
            // Tampilkan semua status
        } else {
            // Default hanya UMKM yang belum terverifikasi
            $query->where(function ($q) {
                $q->where('status_verifikasi', '!=', 'terverifikasi')
                  ->orWhereNull('status_verifikasi');
            });
            $status = 'menunggu';
        }

        if ($request->filled('kecamatan') && $request->kecamatan !== 'Semua') {
            $query->where('kecamatan', $request->kecamatan);
        }

        if ($request->filled('sektor') && $request->sektor !== 'Semua') {
            $query->where('sektor_usaha', $request->sektor);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_usaha', 'like', "%{$search}%")
                  ->orWhere('nama_pemilik', 'like', "%{$search}%")
                  ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        $umkms = $query->latest()->get();

        $format = $request->get('format', 'excel');

        if ($format === 'print' || $format === 'pdf') {
            return view('siap_umkm.export_print', [
                'umkms' => $umkms,
                'status' => $status,
                'kecamatan' => $request->get('kecamatan', 'Semua'),
                'sektor' => $request->get('sektor', 'Semua'),
            ]);
        }

        // Export as Excel / CSV
        $filename = 'data-pendaftaran-umkm-' . ($status === 'menunggu' ? 'belum-verifikasi-' : '') . 'klu-' . date('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($umkms) {
            $file = fopen('php://output', 'w');
            // Output UTF-8 BOM so Microsoft Excel reads Indonesian accents and characters properly
            fputs($file, "\xEF\xBB\xBF");

            // Header row
            fputcsv($file, [
                'No',
                'Nama Usaha',
                'Nama Pemilik',
                'Nomor HP / WhatsApp',
                'Kecamatan',
                'Alamat Lengkap',
                'Sektor Usaha',
                'Website',
                'Media Sosial',
                'Status Verifikasi',
                'Jumlah Produk',
                'Tanggal Pendaftaran'
            ], ';');

            $no = 1;
            foreach ($umkms as $umkm) {
                $medsos = array_filter([
                    $umkm->medsos_instagram ? 'IG: ' . $umkm->medsos_instagram : null,
                    $umkm->medsos_facebook ? 'FB: ' . $umkm->medsos_facebook : null,
                    $umkm->medsos_twitter ? 'X: ' . $umkm->medsos_twitter : null,
                ]);

                fputcsv($file, [
                    $no++,
                    $umkm->nama_usaha,
                    $umkm->nama_pemilik,
                    $umkm->no_hp,
                    $umkm->kecamatan,
                    $umkm->alamat,
                    $umkm->sektor_usaha,
                    $umkm->website ?? '-',
                    count($medsos) ? implode(', ', $medsos) : '-',
                    $umkm->status_verifikasi === 'terverifikasi' ? 'Terverifikasi' : 'Menunggu Verifikasi',
                    $umkm->produks_count,
                    $umkm->created_at ? $umkm->created_at->format('d/m/Y H:i') : '-'
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function create()
    {
        return view('siap_umkm.create');
    }

    public function store(StoreUmkmRequest $request)
    {
        // Validasi tambahan untuk akun login dari admin
        $request->validate([
            'username' => 'required|string|min:3|max:255|unique:akun_umkm,username',
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
        ]);

        $data = $request->validated();

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('umkm', 'public');
        }

        // Simpan data UMKM
        $umkm = Siap_Umkm::create($data);

        // Buat akun login untuk pelaku UMKM
        Siap_AkunUmkm::create([
            'umkm_id' => $umkm->id,
            'email' => $request->email,
            'username' => $request->username,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('umkm.index')->with('success', 'Data UMKM berhasil ditambahkan. Akun login sudah dibuat untuk pelaku UMKM.');
    }

    public function show(Siap_Umkm $umkm)
    {
        return view('siap_umkm.show', compact('umkm'));
    }

    public function edit(Siap_Umkm $umkm)
    {
        $umkm->load('akun');
        return view('siap_umkm.edit', compact('umkm'));
    }

    public function update(UpdateUmkmRequest $request, Siap_Umkm $umkm)
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            if ($umkm->foto) {
                Storage::disk('public')->delete($umkm->foto);
            }
            $data['foto'] = $request->file('foto')->store('umkm', 'public');
        }

        $umkm->update($data);

        // Update atau buat akun login
        $akun = $umkm->akun;
        if ($akun) {
            // Akun sudah ada → update jika ada perubahan
            $akunData = [];
            if ($request->filled('email')) {
                $akunData['email'] = $request->email;
            }
            if ($request->filled('username')) {
                $akunData['username'] = $request->username;
            }
            if ($request->filled('password')) {
                $akunData['password'] = Hash::make($request->password);
            }
            if (!empty($akunData)) {
                $akun->update($akunData);
            }
        } elseif ($request->filled('email') && $request->filled('username') && $request->filled('password')) {
            // Akun belum ada (data lama) → buat akun baru
            Siap_AkunUmkm::create([
                'umkm_id' => $umkm->id,
                'email' => $request->email,
                'username' => $request->username,
                'password' => Hash::make($request->password),
            ]);
        }

        return redirect()->route('umkm.index')->with('success', 'Data UMKM berhasil diubah.');
    }

    public function destroy(Siap_Umkm $umkm)
    {
        if ($umkm->foto) {
            Storage::disk('public')->delete($umkm->foto);
        }
        $umkm->delete();

        return redirect()->route('umkm.index')->with('success', 'Data UMKM berhasil dihapus.');
    }

    public function toggleVerifikasi(Siap_Umkm $umkm)
    {
        $umkm->status_verifikasi = $umkm->status_verifikasi === 'terverifikasi'
            ? 'belum diverifikasi'
            : 'terverifikasi';
        $umkm->save();

        $status = $umkm->status_verifikasi === 'terverifikasi' ? 'Terverifikasi' : 'Belum Diverifikasi';

        // Kirim email notifikasi ke pelaku UMKM saat berhasil diverifikasi
        if ($umkm->status_verifikasi === 'terverifikasi') {
            $email = $umkm->akun?->email;
            if (!$email && filter_var($umkm->akun?->username, FILTER_VALIDATE_EMAIL)) {
                $email = $umkm->akun->username;
            }

            if ($email) {
                try {
                    Mail::to($email)->send(new Siap_UmkmTerverifikasiMail($umkm));
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim email verifikasi UMKM: ' . $e->getMessage());
                }
            }
        }

        return back()->with('success', 'Status verifikasi UMKM "' . $umkm->nama_usaha . '" menjadi ' . $status . '.');
    }

    public function mitraIndex(Siap_Umkm $umkm)
    {
        $mitras = $umkm->mitras()->paginate(10);
        return view('siap_umkm.mitra_index', compact('umkm', 'mitras'));
    }

    public function manageMitra(Siap_Umkm $umkm)
    {
        $mitras = Siap_Mitra::all();
        $assignedMitraIds = $umkm->mitras->pluck('id')->toArray();
        return view('siap_umkm.mitra', compact('umkm', 'mitras', 'assignedMitraIds'));
    }

    public function syncMitra(Request $request, Siap_Umkm $umkm)
    {
        $request->validate([
            'mitra_ids' => 'nullable|array',
            'mitra_ids.*' => 'exists:mitras,id',
        ]);

        $umkm->mitras()->sync($request->mitra_ids ?? []);

        return redirect()->route('umkm.mitra.index', $umkm->id)->with('success', 'Mitra berhasil diperbarui untuk UMKM tersebut.');
    }

    public function detachMitra(Siap_Umkm $umkm, Siap_Mitra $mitra)
    {
        $umkm->mitras()->detach($mitra->id);
        return redirect()->route('umkm.mitra.index', $umkm->id)->with('success', 'Mitra berhasil dilepas dari UMKM tersebut.');
    }
}
