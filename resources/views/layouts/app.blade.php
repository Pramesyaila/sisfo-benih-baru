<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#166534">
    <title>@yield('title', 'Benih & Bibit')</title>
    @include('partials.fonts')
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { DEFAULT: '#16A34A', dark: '#166534' },
                        accent: { DEFAULT: '#EAB308', light: '#FEF9C3' },
                        base: '#F8FAFC'
                    },
                    fontFamily: {
                        sans: ['Poppins', 'ui-sans-serif', 'system-ui', 'sans-serif']
                    }
                }
            }
        };
    </script>
    @include('components.customer.styles')
</head>
<body class="customer-body">
@php
    // Angka pada notifikasi keranjang menghitung jumlah produk (id pesanan item),
    // bukan jumlah unit. Satu produk dengan qty 5 tetap dihitung satu.
    $cartCount = auth()->check() && auth()->user()->isKonsumen()
        ? collect(session('cart', []))->count()
        : 0;

    // Notifikasi digabung per order: satu pesanan = satu entri, berapa pun
    // jumlah produk atau pembaruan notifikasi yang terkait.
    $notificationGroups = collect();
    $unreadCount = 0;

    if (auth()->check() && auth()->user()->isKonsumen()) {
        $notificationGroups = auth()->user()->unreadNotifications()
            ->latest()
            ->limit(50)
            ->get()
            ->groupBy(fn ($notification) => $notification->data['order_id'] ?? $notification->id)
            ->map(function ($notifications) {
                $latest = $notifications->first();

                return [
                    'latest' => $latest,
                    'count' => $notifications->count(),
                ];
            })
            ->sortByDesc(fn ($group) => $group['latest']->created_at)
            ->take(5)
            ->values();

        $unreadCount = $notificationGroups->sum('count');
    }
@endphp

<div class="customer-shell">
    <header class="site-header">
        <div class="customer-container">
            <div class="header-main">
                @php $landingLogo = \App\Models\LandingContent::current()->logoUrl(); @endphp
                <a href="{{ route('catalog.index') }}" class="brand" aria-label="Beranda katalog benih dan bibit">
                    <span class="brand-mark">
                        @if ($landingLogo)
                            <img src="{{ $landingLogo }}" alt="Logo instansi" class="brand-logo">
                        @else
                            <x-customer.icon name="sprout" :size="23"></x-customer.icon>
                        @endif
                    </span>
                    {{-- <span class="brand-copy">
                        <span class="brand-kicker">KATALOG RESMI</span>
                        <span class="brand-name">Benih &amp; Bibit</span>
                    </span> --}}
                </a>

                <form action="{{ route('catalog.index') }}" method="GET" class="header-search" role="search">
                    <span class="header-search__icon"><x-customer.icon name="search" :size="17"></x-customer.icon></span>
                    <input class="header-search__input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari benih atau bibit..." aria-label="Cari benih atau bibit">
                    <button class="header-search__button" type="submit">Cari</button>
                </form>

                @auth
                    @if (auth()->user()->isKonsumen())
                        {{-- Urutan: Katalog, Pesanan, Keranjang, lalu Profil. --}}
                        <nav class="desktop-nav" aria-label="Navigasi pelanggan">
                            <a class="nav-link {{ request()->routeIs('catalog.*') ? 'nav-link--active' : '' }}" href="{{ route('catalog.index') }}">
                                <span class="nav-icon"><x-customer.icon name="leaf" :size="18"></x-customer.icon></span>
                                Katalog
                            </a>
                            <a class="nav-link {{ request()->routeIs('orders.*') ? 'nav-link--active' : '' }}" href="{{ route('orders.index') }}">
                                <span class="nav-icon"><x-customer.icon name="clipboard" :size="18"></x-customer.icon></span>
                                Pesanan
                            </a>
                            <a class="nav-link cart-link {{ request()->routeIs('cart.*', 'checkout.*') ? 'nav-link--active' : '' }}" href="{{ route('cart.index') }}">
                                <span class="nav-icon"><x-customer.icon name="bag" :size="18"></x-customer.icon></span>
                                Keranjang
                                @if ($cartCount > 0)
                                    <span class="cart-count">{{ $cartCount }}</span>
                                @endif
                            </a>
                            <a class="nav-link {{ request()->routeIs('profile.*') ? 'nav-link--active' : '' }}" href="{{ route('profile.show') }}">
                                <span class="nav-icon"><x-customer.icon name="user" :size="18"></x-customer.icon></span>
                                Profil
                            </a>
                        </nav>
                        <div class="header-actions">
                            <details class="notification-menu">
                                <summary class="notification-bell" aria-label="Notifikasi">
                                    <x-customer.icon name="bell" :size="18"></x-customer.icon>
                                    @if ($notificationGroups->isNotEmpty())
                                        <span class="notification-dot">{{ $notificationGroups->count() }}</span>
                                    @endif
                                </summary>
                                <div class="notification-panel">
                                    <p class="notification-panel__title">Notifikasi</p>
                                    @forelse ($notificationGroups as $group)
                                        <form action="{{ route('notifications.read', $group['latest']->id) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="notification-item">
                                                <strong>{{ $group['latest']->data['title'] ?? 'Notifikasi' }}</strong>
                                                <span>{{ $group['latest']->data['message'] ?? '' }}</span>
                                            </button>
                                        </form>
                                    @empty
                                        <p class="notification-panel__empty">Belum ada notifikasi baru.</p>
                                    @endforelse
                                    @if ($notificationGroups->isNotEmpty())
                                        <a class="notification-panel__more" href="{{ route('notifications.index') }}">Lihat semua notifikasi</a>
                                    @endif
                                </div>
                            </details>
                            <span class="header-user">Hai, {{ auth()->user()->name }}</span>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="header-logout" type="submit">Keluar</button>
                            </form>
                        </div>
                    @else
                        <nav class="desktop-nav" aria-label="Navigasi staf">
                            <a class="nav-link {{ request()->routeIs('catalog.*') ? 'nav-link--active' : '' }}" href="{{ route('catalog.index') }}">
                                <span class="nav-icon"><x-customer.icon name="leaf" :size="16"></x-customer.icon></span>
                                Lihat katalog
                            </a>
                            <a class="nav-link" href="{{ route('admin.dashboard') }}">
                                <span class="nav-icon"><x-customer.icon name="clipboard" :size="16"></x-customer.icon></span>
                                Dashboard admin
                            </a>
                        </nav>
                        <div class="header-actions">
                            <span class="header-user">{{ auth()->user()->name }}</span>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="header-logout" type="submit">Keluar</button>
                            </form>
                        </div>
                    @endif
                @else
                    <nav class="desktop-nav" aria-label="Navigasi umum">
                        <a class="nav-link {{ request()->routeIs('catalog.*') ? 'nav-link--active' : '' }}" href="{{ route('catalog.index') }}">
                            <span class="nav-icon"><x-customer.icon name="leaf" :size="16"></x-customer.icon></span>
                            Katalog
                        </a>
                    </nav>
                    <div class="header-actions">
                        <a class="btn btn--quiet btn--small" href="{{ route('login') }}">Masuk</a>
                        <a class="btn btn--gold btn--small" href="{{ route('register') }}">Daftar</a>
                    </div>
                @endauth

                <button id="customer-menu-toggle" class="mobile-menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="customer-mobile-menu">
                    <x-customer.icon name="menu" :size="19"></x-customer.icon>
                </button>
            </div>

            <div id="customer-mobile-menu" class="mobile-menu" aria-hidden="true">
                <form action="{{ route('catalog.index') }}" method="GET" class="header-search mobile-menu__search" role="search">
                    <span class="header-search__icon"><x-customer.icon name="search" :size="17"></x-customer.icon></span>
                    <input class="header-search__input" type="search" name="q" value="{{ request('q') }}" placeholder="Cari benih atau bibit..." aria-label="Cari benih atau bibit">
                    <button class="header-search__button" type="submit">Cari</button>
                </form>
                <nav class="mobile-menu__links" aria-label="Navigasi seluler">
                    <a class="mobile-menu__link {{ request()->routeIs('catalog.*') ? 'mobile-menu__link--active' : '' }}" href="{{ route('catalog.index') }}">
                        <x-customer.icon name="leaf" :size="17"></x-customer.icon>
                        Katalog
                    </a>
                    @auth
                        @if (auth()->user()->isKonsumen())
                            <a class="mobile-menu__link {{ request()->routeIs('orders.*') ? 'mobile-menu__link--active' : '' }}" href="{{ route('orders.index') }}">
                                <x-customer.icon name="clipboard" :size="17"></x-customer.icon>
                                Pesanan saya
                            </a>
                            <a class="mobile-menu__link {{ request()->routeIs('profile.*') ? 'mobile-menu__link--active' : '' }}" href="{{ route('profile.show') }}">
                                <x-customer.icon name="user" :size="17"></x-customer.icon>
                                Profil saya
                            </a>
                            <a class="mobile-menu__link {{ request()->routeIs('cart.*', 'checkout.*') ? 'mobile-menu__link--active' : '' }}" href="{{ route('cart.index') }}">
                                <x-customer.icon name="bag" :size="17"></x-customer.icon>
                                Keranjang
                                @if ($cartCount > 0)
                                    <span class="cart-count">{{ $cartCount }}</span>
                                @endif
                            </a>
                        @else
                            <a class="mobile-menu__link" href="{{ route('admin.dashboard') }}">
                                <x-customer.icon name="clipboard" :size="17"></x-customer.icon>
                                Dashboard admin
                            </a>
                        @endif
                    @else
                        <a class="mobile-menu__link" href="{{ route('login') }}">
                            <x-customer.icon name="user" :size="17"></x-customer.icon>
                            Masuk
                        </a>
                        <a class="mobile-menu__link" href="{{ route('register') }}">
                            <x-customer.icon name="arrow-right" :size="17"></x-customer.icon>
                            Daftar akun
                        </a>
                    @endauth
                </nav>
                @auth
                    <div class="mobile-menu__meta">
                        @if (auth()->user()->isKonsumen() && $notificationGroups->isNotEmpty())
                            <div class="mb-3">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-[var(--muted)]">Notifikasi</p>
                                @foreach ($notificationGroups as $group)
                                    <form action="{{ route('notifications.read', $group['latest']->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="mobile-menu__link w-full text-left">
                                            <x-customer.icon name="bell" :size="17"></x-customer.icon>
                                            {{ $group['latest']->data['title'] ?? 'Notifikasi' }}
                                        </button>
                                    </form>
                                @endforeach
                                <a class="mobile-menu__link" href="{{ route('notifications.index') }}">
                                    <x-customer.icon name="bell" :size="17"></x-customer.icon>
                                    Lihat semua notifikasi
                                </a>
                            </div>
                        @endif
                        <span>{{ auth()->user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="mobile-menu__logout" type="submit">Keluar</button>
                        </form>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <main class="page-main">
        <div class="customer-container">
            {{-- Alert konsisten untuk sisi konsumen. --}}
            <div class="space-y-3 mb-4 empty:mb-0">
                @if (session('success'))
                    <x-customer.alert type="success" :message="session('success')"></x-customer.alert>
                @endif

                @if (session('error'))
                    <x-customer.alert type="error" :message="session('error')"></x-customer.alert>
                @endif

                @if (session('warning'))
                    <x-customer.alert type="warning" :message="session('warning')"></x-customer.alert>
                @endif

                @if ($errors->any())
                    <x-customer.alert
                        type="error"
                        title="Periksa kembali data berikut"
                        :errors="$errors->all()"
                    ></x-customer.alert>
                @endif
            </div>

            @yield('content')
        </div>
    </main>

            <footer class="site-footer">
        <div class="customer-container">
            @php
                $mapQuery = 'Jl. Tentara Pelajar No.10, Ciwaringin, Bogor Tengah, Kota Bogor, Jawa Barat 16124';
            @endphp

            <div class="footer-contact">
                {{-- Kolom kiri: Kontak (atas) + Media Sosial (bawah) --}}
                <div class="footer-contact__left">
                    <div>
                        <h2 class="footer-title">Kontak</h2>
                        <address class="footer-address">
                            <p>
                                <a href="tel:+622512000199">(0251) 200 0199</a>
                                / WA :
                                <a href="https://wa.me/6285183071943" target="_blank" rel="noopener noreferrer">085183071943</a>
                            </p>
                            <p><a href="mailto:brmp.sistem@pertanian.go.id">brmp.sistem@pertanian.go.id</a></p>
                            <p>
                                Jl. Tentara Pelajar No.10, RT.01/RW.07, Ciwaringin,<br>
                                Kecamatan Bogor Tengah,<br>
                                Kota Bogor, Jawa Barat 16124
                            </p>
                            <p>
                                Website :
                                <a href="https://sistem.brmp.pertanian.go.id" target="_blank" rel="noopener noreferrer">https://sistem.brmp.pertanian.go.id</a>
                            </p>
                        </address>
                    </div>

                    <div>
                        <h2 class="footer-title">Media Sosial</h2>
                        <ul class="social-list">
                            <li>
                                <a class="social-link social-link--wa" href="https://wa.me/6285183071943" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp +62 851-8307-1943" title="WhatsApp">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 21l1.65-4.9A9 9 0 1 1 8 19.4L3 21z"></path>
                                        <path d="M9 10c.5 2 2.5 4 5 5l1.3-1.3a.7.7 0 0 1 .8-.15l1.7.8a.7.7 0 0 1 .4.8c-.3 1.2-1.3 1.9-2.5 1.8C10.9 16.5 7.5 13 7.4 9.4c-.1-1.2.6-2.2 1.8-2.5a.7.7 0 0 1 .8.4l.8 1.7a.7.7 0 0 1-.15.8L9 10z" fill="currentColor" stroke="none"></path>
                                    </svg>
                                </a>
                            </li>
                            <li>
                                <a class="social-link social-link--fb" href="https://www.facebook.com/brmpsistem/" target="_blank" rel="noopener noreferrer" aria-label="Facebook BRMP Sistem" title="Facebook">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z"></path>
                                    </svg>
                                </a>
                            </li>
                            <li>
                                <a class="social-link social-link--yt" href="https://www.youtube.com/@BRMPSISTEM" target="_blank" rel="noopener noreferrer" aria-label="YouTube BRMP Sistem" title="YouTube">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"></path>
                                    </svg>
                                </a>
                            </li>
                            <li>
                                <a class="social-link social-link--ig" href="https://www.instagram.com/brmpsistem" target="_blank" rel="noopener noreferrer" aria-label="Instagram brmpsistem" title="Instagram">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="3" width="18" height="18" rx="5"></rect>
                                        <circle cx="12" cy="12" r="4"></circle>
                                        <circle cx="17.3" cy="6.7" r="1" fill="currentColor" stroke="none"></circle>
                                    </svg>
                                </a>
                            </li>
                            <li>
                                <a class="social-link social-link--x" href="https://x.com/BRMPSISTEM" target="_blank" rel="noopener noreferrer" aria-label="X BRMPSISTEM" title="X">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z"></path>
                                    </svg>
                                </a>
                            </li>
                            <li>
                                <a class="social-link social-link--tt" href="https://www.tiktok.com/@brmpsistem" target="_blank" rel="noopener noreferrer" aria-label="TikTok brmpsistem" title="TikTok">
                                    <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"></path>
                                    </svg>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- Kolom kanan: Peta --}}
                <div class="footer-contact__map">
                    <h2 class="footer-title">Lokasi</h2>
                    <div class="footer-map">
                        <iframe
                            src="https://maps.google.com/maps?q={{ urlencode($mapQuery) }}&hl=id&z=17&output=embed"
                            title="Peta lokasi instansi"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen></iframe>
                    </div>
                    <a class="footer-map__link"
                       href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapQuery) }}"
                       target="_blank" rel="noopener noreferrer">
                        Buka di Google Maps &rarr;
                    </a>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} Sistem Informasi Pengelolaan &amp; Penjualan Benih/Bibit</span>
            </div>
        </div>

        <style>
            .footer-contact {
                display: grid;
                grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
                gap: 2rem 3rem;
                align-items: stretch;
                padding: 2rem 0 1.5rem;
            }
            .footer-contact__left {
                display: flex;
                flex-direction: column;
                gap: 1.5rem;
            }
            .footer-address {
                font-style: normal;
                font-size: .875rem;
                line-height: 1.65;
            }
            .footer-address p { margin: 0 0 .6rem; }
            .footer-address a { text-decoration: underline; text-underline-offset: 3px; }
            .footer-address a:hover { opacity: .8; }

            .social-list {
                display: flex;
                flex-wrap: wrap;
                gap: .6rem;
                margin: .75rem 0 0;
                padding: 0;
                list-style: none;
            }
            .social-link {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 2.5rem;
                height: 2.5rem;
                border-radius: 9999px;
                color: inherit;
                background: color-mix(in srgb, currentColor 14%, transparent);
                transition: transform .15s ease, background-color .15s ease, color .15s ease;
            }
            .social-link:hover { transform: translateY(-2px); color: #fff; }
            .social-link--wa:hover { background: #25D366; }
            .social-link--fb:hover { background: #1877F2; }
            .social-link--yt:hover { background: #FF0000; }
            .social-link--ig:hover { background: linear-gradient(45deg, #F58529, #DD2A7B, #8134AF); }
            .social-link--x:hover  { background: #000; }
            .social-link--tt:hover { background: #000; }
            .social-link:focus-visible { outline: 2px solid #EAB308; outline-offset: 2px; }

            /* Peta mengisi tinggi kolom kiri */
            .footer-contact__map { display: flex; flex-direction: column; }
            .footer-map {
                position: relative;
                flex: 1;
                min-height: 260px;
                margin-top: .75rem;
                overflow: hidden;
                border-radius: .75rem;
                background: color-mix(in srgb, currentColor 10%, transparent);
            }
            .footer-map iframe {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                border: 0;
            }
            .footer-map__link {
                align-self: flex-start;
                margin-top: .6rem;
                font-size: .8125rem;
                font-weight: 600;
                text-decoration: underline;
                text-underline-offset: 3px;
            }
            .footer-map__link:hover { opacity: .8; }

            @media (max-width: 768px) {
                .footer-contact { grid-template-columns: 1fr; }
                .footer-map { min-height: 240px; flex: none; height: 240px; }
            }
        </style>
    </footer>
</div>

<script>
    (function () {
        const toggle = document.getElementById('customer-menu-toggle');
        const menu = document.getElementById('customer-mobile-menu');
        if (!toggle || !menu) return;

        toggle.addEventListener('click', function () {
            const isOpen = menu.classList.toggle('is-open');
            menu.setAttribute('aria-hidden', String(!isOpen));
            toggle.setAttribute('aria-expanded', String(isOpen));
            toggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
            toggle.innerHTML = isOpen
                ? '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"></path></svg>'
                : '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>';
        });
    })();
</script>
</body>
</html>
