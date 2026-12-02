@extends('siap_layouts.marketplace')

@section('title', $produk->nama_produk . ' - ' . ($produk->umkm->nama_usaha ?? 'UMKM') . ' | SIAP UMKM Lombok Utara')
@section('canonical_url', route('marketplace.show', [$produk->id, $produk->slug]))

@section('meta')
    <meta name="description" content="{{ $produk->meta_description }}" />
    <meta name="keywords" content="{{ $produk->nama_produk }}, {{ $produk->kategori }}, {{ $produk->umkm->nama_usaha ?? '' }}, SIAP UMKM, UMKM Lombok Utara, Produk Lokal KLU" />
    
    {{-- Open Graph Meta Tags --}}
    <meta property="og:title" content="{{ $produk->nama_produk }} - {{ $produk->umkm->nama_usaha ?? 'UMKM KLU' }} | SIAP UMKM" />
    <meta property="og:description" content="{{ $produk->meta_description }}" />
    <meta property="og:type" content="product" />
    <meta property="og:url" content="{{ route('marketplace.show', [$produk->id, $produk->slug]) }}" />
    @if($produk->foto)
        <meta property="og:image" content="{{ asset(\App\Helpers\FotoHelper::produk($produk->foto)) }}" />
        <meta property="og:image:alt" content="{{ $produk->nama_produk }}" />
    @endif
    <meta property="product:price:amount" content="{{ (int) $produk->harga }}" />
    <meta property="product:price:currency" content="IDR" />
    <meta property="product:availability" content="in stock" />

    {{-- Twitter Cards --}}
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $produk->nama_produk }} - {{ $produk->umkm->nama_usaha ?? 'UMKM KLU' }} | SIAP UMKM" />
    <meta name="twitter:description" content="{{ $produk->meta_description }}" />
    @if($produk->foto)
        <meta name="twitter:image" content="{{ asset(\App\Helpers\FotoHelper::produk($produk->foto)) }}" />
    @endif
@endsection

@section('schema')
    {{-- Structured Data (Schema.org JSON-LD) --}}
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "Product",
        "name": "{{ $produk->nama_produk }}",            "image": [
                "{{ asset(\App\Helpers\FotoHelper::produk($produk->foto ?? null)) }}"
            ],
        "description": "{{ $produk->meta_description }}",
        "category": "{{ $produk->kategori }}",
        "brand": {
            "@@type": "Brand",
            "name": "{{ $produk->umkm->nama_usaha ?? 'UMKM Lombok Utara' }}"
        },
        "offers": {
            "@@type": "Offer",
            "url": "{{ route('marketplace.show', [$produk->id, $produk->slug]) }}",
            "priceCurrency": "IDR",
            "price": {{ (int) $produk->harga }},
            "priceValidUntil": "{{ now()->addYear()->format('Y-m-d') }}",
            "availability": "https://schema.org/InStock",
            "itemCondition": "https://schema.org/NewCondition",
            "seller": {
                "@@type": "LocalBusiness",
                "name": "{{ $produk->umkm->nama_usaha ?? 'UMKM Lombok Utara' }}",
                "telephone": "{{ $produk->umkm->no_hp ?? '' }}",
                "address": {
                    "@@type": "PostalAddress",
                    "addressLocality": "{{ $produk->umkm->kecamatan ?? 'Lombok Utara' }}",
                    "addressRegion": "Nusa Tenggara Barat",
                    "addressCountry": "ID"
                }
            }
        }
    }
    </script>

    {{-- BreadcrumbList Schema --}}
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "BreadcrumbList",
        "itemListElement": [
            {
                "@@type": "ListItem",
                "position": 1,
                "name": "SIAP UMKM",
                "item": "{{ route('marketplace.index') }}"
            },
            {
                "@@type": "ListItem",
                "position": 2,
                "name": "{{ $produk->kategori }}",
                "item": "{{ route('marketplace.kategori', $produk->kategori) }}"
            },
            {
                "@@type": "ListItem",
                "position": 3,
                "name": "{{ $produk->nama_produk }}",
                "item": "{{ route('marketplace.show', [$produk->id, $produk->slug]) }}"
            }
        ]
    }
    </script>
@endsection

@section('content')
{{-- ===== Breadcrumb ===== --}}
<nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs text-on-surface-variant mb-5 overflow-x-auto whitespace-nowrap scrollbar-hide">
    <a href="{{ route('marketplace.index') }}" class="hover:text-primary transition-colors">SIAP UMKM</a>
    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
    <a href="{{ route('marketplace.kategori', $produk->kategori) }}" class="hover:text-primary transition-colors">{{ $produk->kategori }}</a>
    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
    <span class="text-on-surface font-medium" aria-current="page">{{ \Illuminate\Support\Str::limit($produk->nama_produk, 40) }}</span>
</nav>

{{-- ===== Kartu Utama ===== --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 mb-6">
    {{-- Foto --}}
    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl overflow-hidden">
        <div class="relative aspect-[4/3] sm:aspect-[3/2] bg-surface-container flex items-center justify-center text-outline-variant">
            <img src="{{ \App\Helpers\FotoHelper::produk($produk->foto) }}" alt="Foto produk {{ $produk->nama_produk }} asli dari {{ $produk->umkm->nama_usaha ?? 'UMKM' }} Lombok Utara" class="w-full h-full object-cover" fetchpriority="high" />
            @if($produk->is_unggulan)
                <span class="absolute top-2 left-2 inline-flex items-center gap-1 bg-accent text-white text-[10px] font-bold px-2 py-1 rounded-md shadow-sm">
                    <span class="material-symbols-outlined text-[14px]">workspace_premium</span>
                    Unggulan
                </span>
            @endif
        </div>
    </div>

    {{-- Info Produk --}}
    <div class="flex flex-col">
        <div class="flex items-center gap-2 mb-1.5">
            <span class="px-2.5 py-1 bg-primary/10 text-primary text-[11px] font-bold rounded-md uppercase tracking-wider">{{ $produk->kategori }}</span>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-green-100 text-green-700 text-[11px] font-semibold rounded-md">
                <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                Tersedia
            </span>
        </div>

        <h1 class="font-headline font-bold text-xl sm:text-2xl text-on-surface leading-tight mb-1.5">{{ $produk->nama_produk }}</h1>

        <div class="text-2xl sm:text-[26px] font-bold text-accent mb-2">Rp{{ number_format($produk->harga, 0, ',', '.') }}</div>

        {{-- Statistik: jumlah dilihat & nomor HP/WA --}}
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-on-surface-variant mb-4">
            <span class="inline-flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">visibility</span>
                {{ number_format($produk->views) }} kali dilihat
            </span>
            <!-- @if($produk->umkm && $produk->umkm->no_hp)
            <span class="inline-flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">phone_in_talk</span>
                <a href="tel:{{ $produk->umkm->no_hp }}" class="hover:text-primary transition-colors">{{ $produk->umkm->no_hp }}</a>
            </span>
            @endif -->
        </div>

        {{-- Deskripsi --}}
        <div class="mb-4">
            <h3 class="text-xs font-bold text-on-surface uppercase tracking-wider mb-1.5">Deskripsi Produk</h3>
            <div class="text-xs text-on-surface-variant leading-relaxed">
                {!! nl2br(e($produk->deskripsi ?? 'Belum ada deskripsi untuk produk ini.')) !!}
            </div>
        </div>

        {{-- Sertifikasi --}}
        @if($produk->no_halal || $produk->no_pirt || $produk->no_bpom || $produk->no_hki)
        <div class="mb-4">
            <h3 class="text-xs font-bold text-on-surface uppercase tracking-wider mb-2">Sertifikasi</h3>
            <div class="grid grid-cols-2 gap-1.5">
                @if($produk->no_halal)
                    <div class="flex items-center gap-2 px-2.5 py-2 bg-emerald-50/80 rounded-lg border border-emerald-200/60">
                        <div class="shrink-0 w-7 h-7 rounded-md bg-emerald-100 flex items-center justify-center">
                            <span class="material-symbols-outlined text-emerald-600 text-[16px]">verified</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-emerald-800 uppercase tracking-wide">Halal</p>
                            <p class="text-[11px] text-emerald-600 font-medium truncate">{{ $produk->no_halal }}</p>
                        </div>
                    </div>
                @endif
                @if($produk->no_pirt)
                    <div class="flex items-center gap-2 px-2.5 py-2 bg-amber-50/80 rounded-lg border border-amber-200/60">
                        <div class="shrink-0 w-7 h-7 rounded-md bg-amber-100 flex items-center justify-center">
                            <span class="material-symbols-outlined text-amber-600 text-[16px]">fact_check</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-amber-800 uppercase tracking-wide">PIRT</p>
                            <p class="text-[11px] text-amber-600 font-medium truncate">{{ $produk->no_pirt }}</p>
                        </div>
                    </div>
                @endif
                @if($produk->no_bpom)
                    <div class="flex items-center gap-2 px-2.5 py-2 bg-sky-50/80 rounded-lg border border-sky-200/60">
                        <div class="shrink-0 w-7 h-7 rounded-md bg-sky-100 flex items-center justify-center">
                            <span class="material-symbols-outlined text-sky-600 text-[16px]">science</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-sky-800 uppercase tracking-wide">BPOM</p>
                            <p class="text-[11px] text-sky-600 font-medium truncate">{{ $produk->no_bpom }}</p>
                        </div>
                    </div>
                @endif
                @if($produk->no_hki)
                    <div class="flex items-center gap-2 px-2.5 py-2 bg-violet-50/80 rounded-lg border border-violet-200/60">
                        <div class="shrink-0 w-7 h-7 rounded-md bg-violet-100 flex items-center justify-center">
                            <span class="material-symbols-outlined text-violet-600 text-[16px]">gavel</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-violet-800 uppercase tracking-wide">HKI</p>
                            <p class="text-[11px] text-violet-600 font-medium truncate">{{ $produk->no_hki }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Tombol aksi --}}
        @if($produk->umkm && $produk->umkm->no_hp)
        @php
            $wa = preg_replace('/[^0-9]/', '', $produk->umkm->no_hp);
            if (str_starts_with($wa, '0')) {
                $wa = '62' . substr($wa, 1);
            }
            $waText = 'Halo, saya tertarik dengan produk "' . $produk->nama_produk . '" di SIAP UMKM KLU. Apakah masih tersedia?';
        @endphp
        <div class="flex flex-wrap items-center gap-2">
            <a href="https://wa.me/{{ $wa }}?text={{ urlencode($waText) }}" target="_blank" rel="noopener"
                class="inline-flex items-center justify-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs px-4 py-2 rounded-lg transition-colors shadow-sm">
                <i class="fa-brands fa-whatsapp text-[18px]"></i>
                Pesan via WhatsApp
            </a>
            <!-- <a href="tel:{{ $produk->umkm->no_hp }}"
                class="inline-flex items-center gap-2 text-sm text-on-surface-variant hover:text-primary transition-colors">
                <span class="material-symbols-outlined text-[18px]">call</span>
                {{ $produk->umkm->no_hp }}
            </a> -->
        </div>
        @endif
    </div>
</div>

{{-- ===== Kartu Toko UMKM ===== --}}
@if($produk->umkm)
<div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-2 sm:p-3 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
        {{-- Logo UMKM --}}
        <div class="shrink-0 w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center overflow-hidden text-outline-variant">
            @if($produk->umkm->foto)
                <img src="{{ \App\Helpers\FotoHelper::umkm($produk->umkm->foto) }}" alt="{{ $produk->umkm->nama_usaha }}" class="w-full h-full object-cover" />
            @else
                <span class="material-symbols-outlined text-[16px]">storefront</span>
            @endif
        </div>

        <div class="flex-1 min-w-0">
            <p class="text-[9px] font-semibold text-on-surface-variant uppercase tracking-wider mb-0.5">Dijual oleh</p>
            <a href="{{ route('marketplace.toko', $produk->umkm_id) }}" class="font-headline font-bold text-xs text-on-surface hover:text-primary transition-colors truncate block">
                {{ $produk->umkm->nama_usaha }}
            </a>
            <p class="text-[11px] text-on-surface-variant truncate">{{ $produk->umkm->nama_pemilik ?? '-' }} &bull; {{ $produk->umkm->kecamatan ?? '-' }}</p>
            @if($produk->umkm->alamat)
            <p class="flex items-center gap-1 text-[11px] text-on-surface-variant mt-0.5 min-w-0">
                <span class="material-symbols-outlined text-[14px] shrink-0">location_on</span>
                <span class="truncate">{{ $produk->umkm->alamat }}</span>
            </p>
            @endif
        </div>

        {{-- Tombol kontak utama --}}
        <div class="flex flex-wrap gap-1 shrink-0">
            <a href="{{ route('marketplace.toko', $produk->umkm_id) }}"
                class="inline-flex items-center gap-1 text-[11px] font-semibold text-primary bg-primary/10 hover:bg-primary hover:text-white px-2.5 py-1 rounded-lg transition-colors border border-primary/20">
                <span class="material-symbols-outlined text-[14px]">storefront</span>
                Toko
            </a>
            @if($produk->umkm->no_hp)
            @php
                $waToko = preg_replace('/[^0-9]/', '', $produk->umkm->no_hp);
                if (str_starts_with($waToko, '0')) {
                    $waToko = '62' . substr($waToko, 1);
                }
            @endphp
            <a href="https://wa.me/{{ $waToko }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-1 text-[11px] font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-2.5 py-1 rounded-lg shadow-sm">
                <i class="fa-brands fa-whatsapp text-[13px]"></i>
                WA
            </a>
            @endif
            @if($produk->umkm->website)
                <a href="{{ $produk->umkm->website }}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:text-accent bg-primary/5 hover:bg-primary/10 px-2.5 py-1 rounded-lg border border-primary/20 transition-colors">
                    <span class="material-symbols-outlined text-[14px]">language</span>
                    Web
                </a>
            @endif
        </div>
    </div>

    {{-- Daftar kontak lengkap penjual --}}
    @php
        $kontakRows = [];

        if ($produk->umkm->no_hp) {
            $waToko = preg_replace('/[^0-9]/', '', $produk->umkm->no_hp);
            if (str_starts_with($waToko, '0')) {
                $waToko = '62' . substr($waToko, 1);
            }
            $kontakRows[] = [
                'icon' => 'call',
                'brand' => 'whatsapp',
                'color' => 'text-[#25D366]',
                'label' => 'WhatsApp / HP',
                'value' => $produk->umkm->no_hp,
                'url' => 'https://wa.me/' . $waToko,
                'external' => true,
            ];
        }

        if ($produk->umkm->website) {
            $kontakRows[] = [
                'icon' => 'language',
                'label' => 'Website',
                'color' => 'text-primary',
                'value' => $produk->umkm->website,
                'url' => $produk->umkm->website,
                'external' => true,
            ];
        }

        if ($produk->umkm->medsos_facebook) {
            $fb = $produk->umkm->medsos_facebook;
            $kontakRows[] = [
                'brand' => 'facebook',
                'color' => 'text-[#1877F2]',
                'label' => 'Facebook',
                'value' => $fb,
                'url' => str_starts_with($fb, 'http') ? $fb : 'https://facebook.com/' . ltrim($fb, '@/'),
                'external' => true,
            ];
        }

        if ($produk->umkm->medsos_instagram) {
            $ig = $produk->umkm->medsos_instagram;
            $kontakRows[] = [
                'brand' => 'instagram',
                'color' => 'text-[#E4405F]',
                'label' => 'Instagram',
                'value' => $ig,
                'url' => str_starts_with($ig, 'http') ? $ig : 'https://instagram.com/' . ltrim($ig, '@/'),
                'external' => true,
            ];
        }

        if ($produk->umkm->medsos_twitter) {
            $tw = $produk->umkm->medsos_twitter;
            $kontakRows[] = [
                'brand' => 'x-twitter',
                'color' => 'text-[#000000]',
                'label' => 'Twitter / X',
                'value' => $tw,
                'url' => str_starts_with($tw, 'http') ? $tw : 'https://x.com/' . ltrim($tw, '@/'),
                'external' => true,
            ];
        }

        if ($produk->umkm->medsos_threads) {
            $th = $produk->umkm->medsos_threads;
            $kontakRows[] = [
                'brand' => 'threads',
                'color' => 'text-[#000000]',
                'label' => 'Threads',
                'value' => $th,
                'url' => str_starts_with($th, 'http') ? $th : 'https://threads.net/@' . ltrim($th, '@/'),
                'external' => true,
            ];
        }

        if ($produk->umkm->medsos_path) {
            $pt = $produk->umkm->medsos_path;
            $kontakRows[] = [
                'brand' => 'map-location-dot',
                'color' => 'text-[#E4121A]',
                'label' => 'Path',
                'value' => $pt,
                'url' => str_starts_with($pt, 'http') ? $pt : 'https://path.com/' . ltrim($pt, '@/'),
                'external' => true,
            ];
        }

        if ($produk->umkm->medsos_lainnya) {
            $ln = $produk->umkm->medsos_lainnya;
            $kontakRows[] = [
                'icon' => 'link',
                'color' => 'text-on-surface-variant',
                'label' => 'Media Sosial Lain',
                'value' => $ln,
                'url' => str_starts_with($ln, 'http') ? $ln : null,
                'external' => true,
            ];
        }
    @endphp

    @if(count($kontakRows))
    <div class="mt-2 pt-2 border-t border-surface-variant/50">
        <p class="text-[9px] font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Kontak Penjual</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-3 gap-y-1">
            @foreach($kontakRows as $row)
            <div class="flex items-center gap-2.5 min-w-0">
                @if(!empty($row['brand']))
                    @if($row['brand'] === 'map-location-dot')
                        <i class="fa-solid fa-{{ $row['brand'] }} text-[14px] {{ $row['color'] }} shrink-0"></i>
                    @else
                        <i class="fa-brands fa-{{ $row['brand'] }} text-[14px] {{ $row['color'] }} shrink-0"></i>
                    @endif
                @else
                    <span class="material-symbols-outlined text-[14px] {{ $row['color'] }} shrink-0">{{ $row['icon'] }}</span>
                @endif
                <span class="text-[10px] text-on-surface-variant shrink-0">{{ $row['label'] }}</span>
                @if($row['url'] ?? null)
                <a href="{{ $row['url'] }}" @if($row['external'] ?? false) target="_blank" rel="noopener" @endif
                    class="text-[11px] text-primary font-medium hover:text-accent truncate transition-colors">{{ $row['value'] }}</a>
                @else
                <span class="text-[11px] text-on-surface font-medium truncate">{{ $row['value'] }}</span>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endif

{{-- ===== Produk Lain dari UMKM Ini ===== --}}
@if($produkLainnya->isNotEmpty())
<section class="mb-4">
    <h3 class="font-headline font-bold text-lg text-on-surface mb-4">Produk Lain dari {{ $produk->umkm->nama_usaha ?? 'UMKM Ini' }}</h3>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        @foreach($produkLainnya as $lain)
        <div class="group bg-surface-container-lowest border border-surface-variant rounded-xl overflow-hidden hover:shadow-lg hover:-translate-y-0.5 transition-all relative flex flex-col h-full cursor-pointer">
            <a href="{{ route('marketplace.show', [$lain->id, $lain->slug]) }}" class="absolute inset-0 z-10" aria-label="{{ $lain->nama_produk }}"></a>
            <div class="relative w-full aspect-square bg-surface-container overflow-hidden flex items-center justify-center text-outline-variant">
                @if($lain->foto)
                    <img src="{{ \App\Helpers\FotoHelper::produk($lain->foto) }}" alt="Foto {{ $lain->nama_produk }} dari {{ $produk->umkm->nama_usaha ?? 'UMKM' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" />
                @else
                    <span class="material-symbols-outlined text-[40px]">image</span>
                @endif
            </div>
            <div class="p-3 flex flex-col flex-1 gap-1">
                <h4 class="text-sm text-on-surface font-medium line-clamp-2 leading-snug">{{ $lain->nama_produk }}</h4>
                <div class="font-bold text-accent text-sm mt-auto">Rp{{ number_format($lain->harga, 0, ',', '.') }}</div>
            </div>
        </div>
        @endforeach
    </div>
</section>
@endif
@endsection
