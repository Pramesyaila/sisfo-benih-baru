{{--
    Daftar menu navigasi petugas.

    Dipakai dua kali: pada sidebar lebar (desktop) dan pada drawer
    navigasi (mobile). Menghindari duplikasi dan menjaga urutan menu
    selalu sama di kedua tampilan.

    Menu dikelompokkan menurut alur kerja:
    - Penjualan: pesanan masuk sampai barang diambil.
    - Persediaan: data induk dan penyesuaian stok manual.
    - Diseminasi: pengeluaran benih/bibit tanpa pembayaran.
    - Laporan: rekap penjualan dan stok.
    - Sistem: pengaturan aplikasi (khusus petugas layanan).
    - Akun: profil dan katalog publik.
--}}
<a href="{{ route('admin.dashboard') }}"
   class="{{ $linkClass }} {{ request()->routeIs('admin.dashboard') ? $activeClass : '' }}">
    <span class="nav-item">Dashboard</span>
</a>

@if (auth()->user()->isPetugasLayanan())
    <p class="nav-heading">Penjualan</p>

    <a href="{{ route('admin.orders.index') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.orders.*') ? $activeClass : '' }}">
        <span class="nav-item">
            Pesanan
            @if (($pendingOrdersCount ?? 0) > 0)
                <span class="nav-badge nav-badge--orders" title="{{ $pendingOrdersCount }} pesanan baru">{{ $pendingOrdersCount }}</span>
            @endif
        </span>
    </a>

    <a href="{{ route('admin.paymentProofs.index') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.paymentProofs.*') ? $activeClass : '' }}">
        <span class="nav-item">
            Verifikasi Pembayaran
            @if (($pendingPaymentsCount ?? 0) > 0)
                <span class="nav-badge nav-badge--verify" title="{{ $pendingPaymentsCount }} bukti menunggu verifikasi">{{ $pendingPaymentsCount }}</span>
            @endif
        </span>
    </a>

    <a href="{{ route('admin.notifications.index') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.notifications.*') ? $activeClass : '' }}">
        <span class="nav-item">Notifikasi Email</span>
    </a>
@endif

@if (auth()->user()->isPetugasGudang())
    <p class="nav-heading">Penjualan</p>

    <a class="{{ $linkClass }} {{ request()->routeIs('admin.warehouse.*') ? $activeClass : '' }}"
       href="{{ route('admin.warehouse.index') }}">
        <span class="nav-item">
            Pengambilan Benih
            @if (($readyPickupCount ?? 0) > 0)
                <span class="nav-badge nav-badge--orders">{{ $readyPickupCount }}</span>
            @endif
        </span>
    </a>

    <p class="nav-heading">Persediaan</p>

    <a href="{{ route('admin.categories.index') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.categories.*') || request()->routeIs('admin.subcategories.*') ? $activeClass : '' }}">
        <span class="nav-item">Kategori &amp; Varietas</span>
    </a>

    <a href="{{ route('admin.products.index') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.products.*') ? $activeClass : '' }}">
        <span class="nav-item">Produk</span>
    </a>

    <a href="{{ route('admin.stock.index') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.stock.index') ? $activeClass : '' }}">
        <span class="nav-item">Stok Masuk/Keluar</span>
    </a>

    <a href="{{ route('admin.stock.outs.index') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.stock.outs.*') ? $activeClass : '' }}">
        <span class="nav-item">Pengajuan Keluar</span>
    </a>

    <a href="{{ route('admin.stock.history') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.stock.history') ? $activeClass : '' }}">
        <span class="nav-item">Riwayat Stok</span>
    </a>

    <p class="nav-heading">Diseminasi</p>

    <a href="{{ route('admin.diseminations.index') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.diseminations.index') || request()->routeIs('admin.diseminations.letter') ? $activeClass : '' }}">
        <span class="nav-item">Buat Diseminasi</span>
    </a>

    <a href="{{ route('admin.diseminations.letters') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.diseminations.letters') ? $activeClass : '' }}">
        <span class="nav-item">Surat Diseminasi</span>
    </a>

    <a href="{{ route('admin.diseminations.history') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.diseminations.history') || request()->routeIs('admin.diseminations.show') ? $activeClass : '' }}">
        <span class="nav-item">Riwayat Diseminasi</span>
    </a>
@endif

<p class="nav-heading">Laporan</p>

<a href="{{ route('admin.reports.sales') }}"
   class="{{ $linkClass }} {{ request()->routeIs('admin.reports.sales') ? $activeClass : '' }}">
    <span class="nav-item">Laporan Penjualan</span>
</a>

<a href="{{ route('admin.reports.stock') }}"
   class="{{ $linkClass }} {{ request()->routeIs('admin.reports.stock') ? $activeClass : '' }}">
    <span class="nav-item">Laporan Stok</span>
</a>

@if (auth()->user()->isPetugasLayanan())
    <p class="nav-heading">Sistem</p>

    @if (auth()->user()->isSuperAdmin())
        <a href="{{ route('admin.admins.index') }}"
           class="{{ $linkClass }} {{ request()->routeIs('admin.admins.*') ? $activeClass : '' }}">
            <span class="nav-item">Kelola Admin</span>
        </a>
    @endif

    <a href="{{ route('admin.landing.edit') }}"
       class="{{ $linkClass }} {{ request()->routeIs('admin.landing.*') ? $activeClass : '' }}">
        <span class="nav-item">Landing Page</span>
    </a>
@endif

<p class="nav-heading">Akun</p>

<a href="{{ route('profile.show') }}"
   class="{{ $linkClass }} {{ request()->routeIs('profile.*') ? $activeClass : '' }}">
    <span class="nav-item">Profile</span>
</a>

<a href="{{ route('catalog.index') }}" class="{{ $linkClass }}">
    <span class="nav-item">Lihat Katalog</span>
</a>
