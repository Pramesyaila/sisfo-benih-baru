<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Disemination;
use App\Models\DiseminationItem;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\StockOut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $data = [
            'user' => $user,
            'pendingOrdersCount' => Order::where('status', 'dipesan')->count(),
            'pendingPaymentsCount' => PaymentProof::where('status', 'menunggu')->count(),
            'readyPickupCount' => Order::where('status', 'siap_diambil')->count(),
        ];

        if ($user->isPetugasLayanan()) {
            $data['stats'] = [
                'Pesanan Baru' => $data['pendingOrdersCount'],
                'Sedang Diproses' => Order::where('status', 'diproses')->count(),
                'Menunggu Billing' => Order::where('status', 'diproses')
                    ->whereDoesntHave('billing')
                    ->count(),
                'Verifikasi Pembayaran' => $data['pendingPaymentsCount'],
                'Siap Diambil' => Order::where('status', 'siap_diambil')->count(),
                'Selesai' => Order::where('status', 'selesai')->count(),
            ];

            $data['recentOrders'] = Order::with('user')->latest()->limit(8)->get();

            $data['ordersWaitingBilling'] = Order::with('user')
                ->where('status', 'diproses')
                ->whereDoesntHave('billing')
                ->latest()
                ->limit(8)
                ->get();
        } else {
            $data['stats'] = [
                'Total Produk' => Product::count(),
                'Produk Tersedia' => Product::where('stock', '>', 0)->count(),
                'Stok Menipis' => Product::where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count(),
                'Produk Habis' => Product::where('stock', '<=', 0)->count(),
                // 'Siap Diambil' => Order::where('status', 'siap_diambil')->count(),
                // 'Selesai Bulan Ini' => Order::where('status', 'selesai')
                //     ->whereMonth('taken_at', now()->month)
                //     ->whereYear('taken_at', now()->year)
                //     ->count(),
                // 'Stok Masuk Hari Ini' => StockTransaction::where('type', 'masuk')
                //     ->whereDate('created_at', today())
                //     ->sum('qty'),
                // 'Menunggu Surat TTD' => StockOut::where('status', StockOut::STATUS_WAITING)->count(),
            ];

            $data['lowStockProducts'] = Product::whereColumn('stock', '<=', 'min_stock')->orderBy('stock')->limit(8)->get();

            // Jumlah stok dipisah per satuan agar kg, batang, ekor, dst. tidak tercampur.
            $data['stockByUnit'] = Product::where('stock', '>', 0)
                ->selectRaw('packaging_unit, SUM(stock) as total')
                ->groupBy('packaging_unit')
                ->pluck('total', 'packaging_unit');

            $periode = in_array($request->periode, ['bulan_ini', '30_hari'], true) ? $request->periode : 'semua';
$from = match ($periode) {
    'bulan_ini' => now()->startOfMonth(),
    '30_hari' => now()->subDays(30)->startOfDay(),
    default => null,
};

$outgoing = fn () => StockTransaction::where('type', 'keluar')
    ->when($from, fn ($q) => $q->where('created_at', '>=', $from));

$data['periode'] = $periode;

$data['distributionStats'] = [
    'Produk Terjual' => (int) $outgoing()->whereNotNull('order_id')->sum('qty'),
    'Produk Diseminasi' => (int) $outgoing()->where('reason', 'diseminasi')->sum('qty'),
    'Produk Mati' => (int) $outgoing()->where('reason', 'mati')->sum('qty'),
];

// Distribusi per kabupaten/kota berasal dari dua jalur:
// 1. Pengajuan stok keluar manual dengan alasan diseminasi.
// 2. Surat diseminasi baru yang sudah disetujui.
$manualRegencies = StockOut::query()
    ->join('regencies', 'regencies.id', '=', 'stock_outs.regency_id')
    ->where('stock_outs.status', StockOut::STATUS_DONE)
    ->where('stock_outs.reason', 'diseminasi')
    ->when($from, fn ($q) => $q->where('stock_outs.completed_at', '>=', $from))
    ->selectRaw('regencies.name as label, SUM(stock_outs.qty) as total')
    ->groupBy('regencies.id', 'regencies.name')
    ->pluck('total', 'label');

$diseminationRegencies = DiseminationItem::query()
    ->join('diseminations', 'diseminations.id', '=', 'disemination_items.disemination_id')
    ->join('regencies', 'regencies.id', '=', 'diseminations.regency_id')
    ->where('diseminations.status', Disemination::STATUS_DONE)
    ->when($from, fn ($q) => $q->where('diseminations.approved_at', '>=', $from))
    ->selectRaw('regencies.name as label, SUM(disemination_items.qty) as total')
    ->groupBy('regencies.id', 'regencies.name')
    ->pluck('total', 'label');

$regencyTotals = [];
foreach ([$manualRegencies, $diseminationRegencies] as $rows) {
    foreach ($rows as $label => $total) {
        $regencyTotals[$label] = ($regencyTotals[$label] ?? 0) + (int) $total;
    }
}

arsort($regencyTotals);

$data['regencyChart'] = collect($regencyTotals)
    ->take(10)
    ->map(fn ($total, $label) => (object) ['label' => $label, 'total' => (int) $total])
    ->values();

// Top 5 provinsi tujuan diseminasi (stok keluar manual + surat diseminasi).
$manualProvinces = StockOut::query()
    ->join('regencies', 'regencies.id', '=', 'stock_outs.regency_id')
    ->join('provinces', 'provinces.id', '=', 'regencies.province_id')
    ->where('stock_outs.status', StockOut::STATUS_DONE)
    ->where('stock_outs.reason', 'diseminasi')
    ->when($from, fn ($q) => $q->where('stock_outs.completed_at', '>=', $from))
    ->selectRaw('provinces.name as label, SUM(stock_outs.qty) as total')
    ->groupBy('provinces.id', 'provinces.name')
    ->pluck('total', 'label');

$letterProvinces = DiseminationItem::query()
    ->join('diseminations', 'diseminations.id', '=', 'disemination_items.disemination_id')
    ->join('regencies', 'regencies.id', '=', 'diseminations.regency_id')
    ->join('provinces', 'provinces.id', '=', 'regencies.province_id')
    ->where('diseminations.status', Disemination::STATUS_DONE)
    ->when($from, fn ($q) => $q->where('diseminations.approved_at', '>=', $from))
    ->selectRaw('provinces.name as label, SUM(disemination_items.qty) as total')
    ->groupBy('provinces.id', 'provinces.name')
    ->pluck('total', 'label');

$provinceTotals = [];
foreach ([$manualProvinces, $letterProvinces] as $rows) {
    foreach ($rows as $label => $total) {
        $provinceTotals[$label] = ($provinceTotals[$label] ?? 0) + (int) $total;
    }
}
arsort($provinceTotals);
$data['provinceChart'] = collect($provinceTotals)->take(5);

// Terlaris = hanya dari penjualan (pesanan), bukan diseminasi atau produk mati.
$data['topProducts'] = $outgoing()
    ->whereNotNull('order_id')
    ->with('product:id,name,packaging_unit')
    ->selectRaw('product_id, SUM(qty) as total')
    ->groupBy('product_id')
    ->orderByDesc('total')
    ->limit(5)
    ->get();
        }

        return view('admin.dashboard.index', $data);
    }
}