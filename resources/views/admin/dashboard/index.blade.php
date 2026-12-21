@extends('layouts.admin')

@section('title', 'Dashboard - ' . $user->roleLabel())

@section('content')

@if(isset($distributionStats))
<form method="GET" class="mb-4 flex items-center gap-2 text-sm">
        <label class="text-gray-500">Periode distribusi:</label>
        <select name="periode" onchange="this.form.submit()" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="semua" @selected($periode === 'semua')>Semua</option>
            <option value="bulan_ini" @selected($periode === 'bulan_ini')>Bulan Ini</option>
            <option value="30_hari" @selected($periode === '30_hari')>30 Hari Terakhir</option>
        </select>
    </form>
<h3 class="font-semibold text-primary-dark mb-2">Penyaluran produk</h3>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    @foreach($distributionStats as $label => $value)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs text-gray-500 mb-1">{{ $label }}</p>
            <p class="text-2xl font-bold text-primary-dark">
                {{ number_format($value, 0, ',', '.') }}
            </p>
        </div>
    @endforeach
</div>
@endif

@if(isset($distributionStats))
    <h3 class="font-semibold text-primary-dark mb-2">Kondisi stok saat ini</h3>
@endif
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @foreach($stats as $label => $value)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs text-gray-500 mb-1">{{ $label }}</p>
            <p class="text-2xl font-bold text-primary-dark">{{ $value }}</p>
        </div>
    @endforeach
</div>

@if(isset($distributionStats))

    @if($stockByUnit->isNotEmpty())
        <div class="bg-white rounded-xl border border-gray-100 px-5 py-3 mb-6 flex flex-wrap gap-x-6 gap-y-1 text-sm">
            <span class="text-gray-500">Jumlah stok tersedia:</span>
            @foreach($stockByUnit as $unit => $total)
                <span class="font-semibold text-primary-dark">{{ number_format($total, 0, ',', '.') }} {{ $unit }}</span>
            @endforeach
        </div>
    @endif

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="px-5 py-3 font-semibold border-b flex items-center justify-between">
                <span>Top 5 Provinsi Penerima Diseminasi</span>
            </div>
            <div class="p-5">
                @if($provinceChart->isEmpty())
                    <p class="py-6 text-center text-gray-400 text-sm">Belum ada data diseminasi.</p>
                @else
                    <div style="height: {{ max(180, $provinceChart->count() * 36) }}px"><canvas id="province-chart"></canvas></div>
                @endif
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
            <div class="px-5 py-3 font-semibold border-b flex items-center justify-between">
                <span>Top 5 Produk Terlaris</span>
                <a href="{{ route('admin.stock.history', ['type' => 'keluar']) }}" class="text-xs text-primary-dark font-semibold hover:underline">Lihat selengkapnya →</a>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-base text-gray-500 text-left">
                    <tr><th class="px-4 py-3 w-10">#</th><th class="px-4 py-3">Produk</th><th class="px-4 py-3">Terjual</th></tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($topProducts as $i => $row)
                    <tr>
                        <td class="px-4 py-3">{{ $i + 1 }}</td>
                        <td class="px-4 py-3 font-medium">{{ $row->product->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ number_format($row->total, 0, ',', '.') }} {{ $row->product->packaging_unit ?? '' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400">Belum ada penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="px-5 py-3 font-semibold border-b flex items-center justify-between">
                <span>Top 10 Kabupaten/Kota Penerima</span>
                <a href="{{ route('admin.stock.history', ['reason' => 'diseminasi']) }}" class="text-xs text-primary-dark font-semibold hover:underline">Lihat selengkapnya →</a>
            </div>
            <div class="p-5">
                @if($regencyChart->isEmpty())
                    <p class="py-6 text-center text-gray-400 text-sm">Belum ada data diseminasi.</p>
                @else
                    <div style="height: {{ max(180, $regencyChart->count() * 36) }}px"><canvas id="regency-chart"></canvas></div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            if (typeof Chart === 'undefined') return;
            function draw(id, labels, data) {
                var el = document.getElementById(id);
                if (!el) return;
                new Chart(el, {
                    type: 'bar',
                    data: { labels: labels, datasets: [{ label: 'Jumlah', data: data, backgroundColor: '#16A34A' }] },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                });
            }
            draw('province-chart', @json($provinceChart->keys()), @json($provinceChart->values()));
            draw('regency-chart', @json($regencyChart->pluck('label')), @json($regencyChart->pluck('total')));
        })();
    </script>
    @endpush
@endif

@if(isset($recentOrders))
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <div class="px-5 py-3 font-semibold border-b">Pesanan Terbaru</div>
        <table class="w-full text-sm">
            <thead class="bg-base text-gray-500 text-left">
                <tr><th class="px-4 py-3">No. Pesanan</th><th class="px-4 py-3">Konsumen</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Status</th><th></th></tr>
            </thead>
            <tbody class="divide-y">
                @forelse($recentOrders as $order)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $order->order_number }}</td>
                    <td class="px-4 py-3">{{ $order->user->name }}</td>
                    <td class="px-4 py-3">{{ $order->formattedTotal() }}</td>
                    <td class="px-4 py-3"><span class="badge {{ $order->statusBadgeColor() }}">{{ \App\Models\Order::statusLabel($order->status) }}</span></td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('admin.orders.show', $order) }}" class="text-primary-dark hover:underline">Detail</a></td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@if(isset($ordersWaitingBilling))
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <div class="px-5 py-3 font-semibold border-b flex items-center justify-between">
            <span>Pesanan Menunggu Billing</span>
            <a href="{{ route('admin.orders.index', ['status' => 'diproses']) }}" class="text-xs text-primary-dark font-semibold hover:underline">Lihat semua →</a>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-base text-gray-500 text-left">
                <tr><th class="px-4 py-3">No. Pesanan</th><th class="px-4 py-3">Konsumen</th><th class="px-4 py-3">Total</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y">
                @forelse($ordersWaitingBilling as $order)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $order->order_number }}</td>
                    <td class="px-4 py-3">{{ $order->user->name }}</td>
                    <td class="px-4 py-3">{{ $order->formattedTotal() }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.orders.show', $order) }}" class="text-primary-dark hover:underline">Terbitkan billing</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">Tidak ada pesanan yang menunggu billing.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@if(isset($lowStockProducts))
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <div class="px-5 py-3 font-semibold border-b">Produk Stok Menipis</div>
        <table class="w-full text-sm">
            <thead class="bg-base text-gray-500 text-left">
                <tr><th class="px-4 py-3">Produk</th><th class="px-4 py-3">Stok</th><th class="px-4 py-3">Batas Minimum</th></tr>
            </thead>
            <tbody class="divide-y">
                @forelse($lowStockProducts as $p)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $p->name }}</td>
                    <td class="px-4 py-3 text-accent font-semibold">{{ $p->stock }} {{ $p->packaging_unit }}</td>
                    <td class="px-4 py-3">{{ $p->min_stock }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400">Semua stok aman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
