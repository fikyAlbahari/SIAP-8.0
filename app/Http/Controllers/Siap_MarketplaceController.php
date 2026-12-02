<?php

namespace App\Http\Controllers;

use App\Models\Siap_Produk;
use App\Models\Siap_Umkm;
use App\Models\Siap_Event;
use Illuminate\Http\Request;

class Siap_MarketplaceController extends Controller
{
    public function index(Request $request)
    {
        $query = Siap_Produk::with('umkm')
            ->terverifikasi()
            ->whereHas('umkm');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_produk', 'like', "%{$search}%")
                  ->orWhereHas('umkm', fn ($qUmkm) => $qUmkm->where('nama_usaha', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $query->where('kategori', $request->kategori);
        }

        $produks = $query->orderByDesc('is_unggulan')->latest()->paginate(12)->withQueryString();

        $totalProduk = Siap_Produk::terverifikasi()->count();
        $totalUmkm = Siap_Umkm::count();

        // Ambil event yang sedang dibuka pendaftarannya atau akan datang
        $events = Siap_Event::whereIn('status', ['Pendaftaran Dibuka', 'Berjalan'])
            ->orderBy('start_date', 'desc')
            ->limit(6)
            ->get();

        return view('siap_marketplace.index', compact('produks', 'totalProduk', 'totalUmkm', 'events'));
    }

    /**
     * Halaman kategori produk khusus untuk SEO indexing.
     */
    public function kategori(Request $request, string $kategori)
    {
        $request->merge(['kategori' => $kategori]);
        return $this->index($request);
    }

    /**
     * Detail produk dengan URL SEO-friendly & Canonical URL.
     */
    public function show(Request $request, Siap_Produk $produk, ?string $slug = null)
    {
        // 301 Redirect jika slug lama/salah dimasukkan
        if ($slug !== null && $slug !== $produk->slug) {
            return redirect()->route('marketplace.show', [$produk->id, $produk->slug], 301);
        }

        // Pastikan hanya produk terverifikasi yang dapat diakses publik
        // (Kecuali dibuka oleh admin atau UMKM pemilik produk tersebut)
        $isAdmin = auth()->check();
        $isOwner = session('umkm_id') && session('umkm_id') == $produk->umkm_id;

        if ($produk->status_verifikasi !== 'terverifikasi' && !$isAdmin && !$isOwner) {
            abort(404, 'Produk belum diverifikasi atau tidak tersedia.');
        }

        $produk->load('umkm');

        // Naikkan penghitung dilihat setiap halaman produk dibuka
        $produk->increment('views');
        $produk->refresh();

        $produkLainnya = Siap_Produk::with('umkm')
            ->terverifikasi()
            ->where('umkm_id', $produk->umkm_id)
            ->where('id', '!=', $produk->id)
            ->latest()
            ->limit(4)
            ->get();

        return view('siap_marketplace.show', compact('produk', 'produkLainnya'));
    }

    /**
     * Tampilan profil toko UMKM (Storefront) dengan URL SEO-friendly & Canonical URL.
     */
    public function toko(Request $request, Siap_Umkm $umkm, ?string $slug = null)
    {
        // 301 Redirect jika slug lama/salah dimasukkan
        if ($slug !== null && $slug !== $umkm->slug) {
            return redirect()->route('marketplace.toko', [$umkm->id, $umkm->slug], 301);
        }

        $query = $umkm->produks()->terverifikasi();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('nama_produk', 'like', "%{$search}%");
        }

        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $query->where('kategori', $request->kategori);
        }

        $produks = $query->orderByDesc('is_unggulan')->latest()->paginate(12)->withQueryString();
        $totalProdukToko = $umkm->produks()->terverifikasi()->count();

        return view('siap_marketplace.toko', compact('umkm', 'produks', 'totalProdukToko'));
    }
}
