<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Siap_AuthController;
use App\Http\Controllers\Siap_DashboardController;
use App\Http\Controllers\Siap_UmkmController;
use App\Http\Controllers\Siap_ProdukController;
use App\Http\Controllers\Siap_TransaksiController;
use App\Http\Controllers\Siap_KatalogController;
use App\Http\Controllers\Siap_MediaPromosiController;
use App\Http\Controllers\Siap_EventController;
use App\Http\Controllers\Siap_MarketplaceController;
use App\Http\Controllers\Siap_RegistrasiController;
use App\Http\Controllers\Siap_UmkmAuthController;
use App\Http\Controllers\Siap_UmkmDashboardController;
use App\Http\Controllers\Siap_UmkmProdukController;
use App\Http\Controllers\Siap_UmkmEventController;
use App\Http\Controllers\Siap_UmkmPelatihanController;
use App\Http\Controllers\Siap_PelatihanController;
use App\Http\Controllers\Siap_MitraController;
use App\Http\Controllers\Siap_SearchController;
use App\Http\Controllers\Siap_SitemapController;
use App\Http\Controllers\Siap_NotifikasiController;

/*
|--------------------------------------------------------------------------
| SIAP UMKM Routes (Proyek 2) — prefix: siap-umkm
|--------------------------------------------------------------------------
*/

// Sitemap XML Dinamis untuk Google Search Console
Route::get('/sitemap.xml', [Siap_SitemapController::class, 'index'])->name('sitemap');

Route::prefix('siap-umkm')->group(function () {

    // Buku Panduan Penggunaan & User Manual
    Route::get('/panduan', function () {
        return view('siap_panduan.manual');
    })->name('panduan.manual');

    Route::get('/panduan/download', function () {
        $pdfPath = base_path('BUKU_PANDUAN_SIAP_UMKM_KLU.pdf');
        if (file_exists($pdfPath)) {
            return response()->download($pdfPath, 'BUKU_PANDUAN_SIAP_UMKM_KLU.pdf', [
                'Content-Type' => 'application/pdf',
            ]);
        }
        return redirect()->route('panduan.manual');
    })->name('panduan.download');

    // Marketplace publik (tanpa login) — pengunjung dicatat sekali per sesi
    Route::middleware('catat.pengunjung')->group(function () {
        Route::get('/', [Siap_MarketplaceController::class, 'index'])->name('home');
        Route::get('/marketplace', [Siap_MarketplaceController::class, 'index'])->name('marketplace.index');
        Route::get('/marketplace/kategori/{kategori}', [Siap_MarketplaceController::class, 'kategori'])->name('marketplace.kategori');
        Route::get('/marketplace/toko/{umkm}/{slug?}', [Siap_MarketplaceController::class, 'toko'])->name('marketplace.toko');
        Route::get('/marketplace/{produk}/{slug?}', [Siap_MarketplaceController::class, 'show'])->name('marketplace.show');

        // Pendaftaran UMKM publik (tanpa login)
        Route::get('/daftar', [Siap_RegistrasiController::class, 'create'])->name('registrasi.create');
        Route::post('/daftar', [Siap_RegistrasiController::class, 'store'])->name('registrasi.store');

        // Login UMKM publik (tanpa login)
        Route::get('/umkm/login', [Siap_UmkmAuthController::class, 'showLoginForm'])->name('umkm.login');
        Route::post('/umkm/login', [Siap_UmkmAuthController::class, 'login'])->name('umkm.login.post');
    });

    // Portal & Dashboard UMKM (wajib login sebagai UMKM)
    Route::middleware('umkm.auth')->prefix('umkm')->as('umkm.')->group(function () {
        Route::post('/logout', [Siap_UmkmAuthController::class, 'logout'])->name('logout');

        // 1. Overview & Profil
        Route::get('/dashboard', [Siap_UmkmDashboardController::class, 'index'])->name('dashboard');
        Route::put('/profil', [Siap_UmkmDashboardController::class, 'updateProfil'])->name('profil.update');

        // 2. Pengelolaan Produk Saya
        Route::get('/produk', [Siap_UmkmProdukController::class, 'index'])->name('produk.index');
        Route::get('/produk/create', [Siap_UmkmProdukController::class, 'create'])->name('produk.create');
        Route::post('/produk', [Siap_UmkmProdukController::class, 'store'])->name('produk.store');
        Route::get('/produk/{produk}/edit', [Siap_UmkmProdukController::class, 'edit'])->name('produk.edit');
        Route::put('/produk/{produk}', [Siap_UmkmProdukController::class, 'update'])->name('produk.update');
        Route::delete('/produk/{produk}', [Siap_UmkmProdukController::class, 'destroy'])->name('produk.destroy');

        // 3. Bazar & Event
        Route::get('/events', [Siap_UmkmEventController::class, 'index'])->name('events.index');
        Route::post('/events/{event}/daftar', [Siap_UmkmEventController::class, 'daftar'])->name('events.daftar');
        Route::post('/events/{event}/batal', [Siap_UmkmEventController::class, 'batal'])->name('events.batal');
        Route::get('/events/{event}/formulir', [Siap_UmkmEventController::class, 'formulirDaftarUlang'])->name('events.formulir');

        // 4. Pelatihan UMKM
        Route::get('/pelatihan', [Siap_UmkmPelatihanController::class, 'index'])->name('pelatihan.index');
        Route::post('/pelatihan/{pelatihan}/daftar', [Siap_UmkmPelatihanController::class, 'daftar'])->name('pelatihan.daftar');
        Route::post('/pelatihan/{pelatihan}/batal', [Siap_UmkmPelatihanController::class, 'batal'])->name('pelatihan.batal');
        Route::get('/pelatihan/{pelatihan}/formulir', [Siap_UmkmPelatihanController::class, 'formulirDaftarUlang'])->name('pelatihan.formulir');

        // Notifikasi
        Route::post('/notifikasi/{notifikasi}/baca', [Siap_NotifikasiController::class, 'markRead'])->name('notifikasi.mark-read');
        Route::post('/notifikasi/baca-semua', [Siap_NotifikasiController::class, 'markAllRead'])->name('notifikasi.mark-all-read');
    });

    Route::middleware('guest')->group(function () {
        Route::get('/login', [Siap_AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [Siap_AuthController::class, 'login'])->name('login.post');
    });

    Route::middleware(['auth'])->prefix('admin')->group(function () {
        Route::post('/logout', [Siap_AuthController::class, 'logout'])->name('logout');

        Route::get('/dashboard', [Siap_DashboardController::class, 'index'])->name('dashboard');
        Route::get('/cari', [Siap_SearchController::class, 'index'])->name('cari');

        Route::get('/profil', [Siap_AuthController::class, 'index'])->name('profil.index');
        Route::put('/profil/foto', [Siap_AuthController::class, 'updatePhoto'])->name('profil.update-photo');
        Route::put('/profil/name', [Siap_AuthController::class, 'updateName'])->name('profil.update-name');
        Route::put('/profil/username', [Siap_AuthController::class, 'updateUsername'])->name('profil.update-username');
        Route::put('/profil/whatsapp', [Siap_AuthController::class, 'updateWhatsapp'])->name('profil.update-whatsapp');
        Route::put('/profil/password', [Siap_AuthController::class, 'updatePassword'])->name('profil.update-password');

        Route::get('/umkm/export', [Siap_UmkmController::class, 'export'])->name('umkm.export');
        Route::resource('umkm', Siap_UmkmController::class);
        Route::post('/umkm/{umkm}/verifikasi', [Siap_UmkmController::class, 'toggleVerifikasi'])->name('umkm.verifikasi');
        Route::get('/umkm/{umkm}/produk', [Siap_ProdukController::class, 'indexByUmkm'])->name('admin.umkm.produk.index');
        Route::get('/umkm/{umkm}/mitra', [Siap_UmkmController::class, 'mitraIndex'])->name('umkm.mitra.index');
        Route::get('/umkm/{umkm}/mitra/assign', [Siap_UmkmController::class, 'manageMitra'])->name('umkm.mitra.assign');
        Route::post('/umkm/{umkm}/mitra/assign', [Siap_UmkmController::class, 'syncMitra'])->name('umkm.mitra.sync');
        Route::delete('/umkm/{umkm}/mitra/{mitra}', [Siap_UmkmController::class, 'detachMitra'])->name('umkm.mitra.detach');
        Route::post('/produk/{produk}/toggle-unggulan', [Siap_ProdukController::class, 'toggleUnggulan'])->name('produk.toggle-unggulan');
        Route::post('/produk/{produk}/verifikasi', [Siap_ProdukController::class, 'toggleVerifikasi'])->name('produk.verifikasi');
        Route::get('/produk/kategori/{kategori}', [Siap_ProdukController::class, 'kategori'])->name('produk.kategori');
        Route::get('/produk/export', [Siap_ProdukController::class, 'export'])->name('produk.export');
        Route::resource('produk', Siap_ProdukController::class);
        Route::resource('transaksi', Siap_TransaksiController::class);

        Route::resource('katalog', Siap_KatalogController::class);
        Route::resource('pelatihan', Siap_PelatihanController::class);
        Route::get('/pelatihan/{pelatihan}/peserta', [Siap_PelatihanController::class, 'managePeserta'])->name('pelatihan.peserta.index');
        Route::post('/pelatihan/{pelatihan}/peserta', [Siap_PelatihanController::class, 'syncPeserta'])->name('pelatihan.peserta.sync');
        Route::post('/pelatihan/{pelatihan}/peserta/{umkm}/verifikasi', [Siap_PelatihanController::class, 'verifikasiPeserta'])->name('pelatihan.peserta.verifikasi');
        Route::delete('/pelatihan/{pelatihan}/peserta/{umkm}', [Siap_PelatihanController::class, 'hapusPeserta'])->name('pelatihan.peserta.destroy');
        Route::get('/pelatihan/{pelatihan}/peserta/{umkm}/formulir', [Siap_PelatihanController::class, 'formulirDaftarUlang'])->name('pelatihan.peserta.formulir');
        Route::resource('mitra', Siap_MitraController::class);
        Route::get('/media-promosi', [Siap_MediaPromosiController::class, 'index'])->name('media-promosi.index');
        Route::get('/events/{event}/peserta', [Siap_EventController::class, 'managePeserta'])->name('events.peserta.index');
        Route::post('/events/{event}/peserta/{umkm}/verifikasi', [Siap_EventController::class, 'verifikasiPeserta'])->name('events.peserta.verifikasi');
        Route::delete('/events/{event}/peserta/{umkm}', [Siap_EventController::class, 'hapusPeserta'])->name('events.peserta.destroy');
        Route::get('/events/{event}/peserta/{umkm}/formulir', [Siap_EventController::class, 'formulirDaftarUlang'])->name('events.peserta.formulir');
        Route::resource('events', Siap_EventController::class);

        // Notifikasi admin
        Route::post('/notifikasi/{notifikasi}/baca', [Siap_NotifikasiController::class, 'markRead'])->name('notifikasi.mark-read');
        Route::post('/notifikasi/baca-semua', [Siap_NotifikasiController::class, 'markAllRead'])->name('notifikasi.mark-all-read');
    });
});
