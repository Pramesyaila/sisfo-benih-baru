<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Province;
use App\Models\StockOut;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class StockOutController extends Controller
{
    public function index(Request $request)
    {
        $stockOuts = StockOut::with(['product.category.parent.parent', 'regency.province', 'requester', 'transaction'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.stock.outs', compact('stockOuts'));
    }
public function distribution(Request $request)
{
    $query = StockOut::with(['product', 'regency.province', 'transaction'])
        ->where('status', StockOut::STATUS_DONE)
        ->where('reason', 'diseminasi')
        ->when($request->filled('province_id'), fn ($q) => $q->whereHas('regency', fn ($r) => $r->where('province_id', $request->province_id)))
        ->when($request->filled('regency_id'), fn ($q) => $q->where('regency_id', $request->regency_id))
        ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->product_id))
        ->when($request->filled('from'), fn ($q) => $q->whereDate('completed_at', '>=', $request->from))
        ->when($request->filled('to'), fn ($q) => $q->whereDate('completed_at', '<=', $request->to));

    return view('admin.stock.distribution', [
        'distributions' => (clone $query)->latest('completed_at')->paginate(15)->withQueryString(),
        'totalQty' => (clone $query)->sum('qty'),
        'provinces' => Province::with(['regencies' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
        'products' => Product::orderBy('name')->get(['id', 'name']),
    ]);
}
    public function create(Product $product)
    {
        $product->load('category.parent.parent');

        return view('admin.stock.out-create', [
            'product' => $product,
            'provinces' => Province::with(['regencies' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'canDeclareDead' => $product->canBeDeclaredDead(),
        ]);
    }

    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(['diseminasi', 'mati'])],
            'qty' => ['required', 'integer', 'min:1'],
            'letter_number' => ['nullable', 'string', 'max:255'],
'letter_date' => ['required', 'date'],
'regency_id' => ['required_if:reason,diseminasi', 'nullable', 'exists:regencies,id'],
'purpose' => ['required', 'string', 'max:1000'],
'first_name' => ['required', 'string', 'max:255'],
'first_position' => ['required', 'string', 'max:255'],
'first_address' => ['required', 'string', 'max:500'],
'first_nip' => ['nullable', 'string', 'max:30'],
'second_name' => ['required', 'string', 'max:255'],
'second_position' => ['required', 'string', 'max:255'],
'second_address' => ['required', 'string', 'max:500'],
'second_nip' => ['nullable', 'string', 'max:30'],
'knows_name' => ['required', 'string', 'max:255'],
'knows_position' => ['required', 'string', 'max:255'],
'knows_nip' => ['nullable', 'string', 'max:30'],
        ]);

        if ($data['reason'] === 'mati' && ! $product->canBeDeclaredDead()) {
            return back()->withInput()->with('error', 'Produk Mati hanya dapat diajukan untuk produk kategori ayam.');
        }

        if ($data['qty'] > $product->stock) {
            return back()->withInput()->with('error', 'Jumlah stok keluar melebihi stok yang tersedia.');
        }

        if ($data['reason'] === 'mati') {
            $data['regency_id'] = null;
        }

        StockOut::create(array_merge($data, [
    'product_id' => $product->id,
    'status' => StockOut::STATUS_WAITING,
    // Nomor resmi bisa diisi manual; kosong = dibuat otomatis.
    'letter_number' => $data['letter_number'] ?? ('SK/' . now()->format('Ymd') . '/' . strtoupper(Str::random(5))),
    // Kolom lama (wajib di database) diisi dari Pihak Pertama.
    'signer_name' => $data['first_name'],
    'signer_position' => $data['first_position'],
    'requested_by' => Auth::id(),
]));

        return redirect()->route('admin.stock.outs.index')
            ->with('success', 'Pengajuan dibuat. Cetak surat, tanda tangani, lalu unggah surat yang sudah ditandatangani. Stok baru berkurang setelah surat diunggah.');
    }

    public function print(StockOut $stockOut)
    {
        $stockOut->load(['product.category.parent.parent', 'regency.province', 'requester']);

        return view('admin.stock.print-out', compact('stockOut'));
    }

    public function upload(Request $request, StockOut $stockOut)
    {
        if (! $stockOut->isWaiting()) {
            return back()->with('error', 'Pengajuan ini sudah tidak menunggu surat TTD.');
        }

        $request->validate([
            'signed_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $path = $request->file('signed_file')->store('stock-proofs', 'local');

        try {
            DB::transaction(function () use ($stockOut, $path) {
                $out = StockOut::whereKey($stockOut->id)->lockForUpdate()->firstOrFail();

                if (! $out->isWaiting()) {
                    throw new RuntimeException('Pengajuan ini sudah tidak menunggu surat TTD.');
                }

                $product = Product::whereKey($out->product_id)->lockForUpdate()->firstOrFail();

                if ($out->qty > $product->stock) {
                    throw new RuntimeException('Stok saat ini tidak mencukupi untuk pengajuan ini. Batalkan lalu ajukan ulang dengan jumlah yang sesuai.');
                }

                $before = $product->stock;
                $after = $before - $out->qty;
                $product->update(['stock' => $after]);

                StockTransaction::create([
                    'product_id' => $product->id,
                    'type' => 'keluar',
                    'qty' => $out->qty,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'note' => Str::limit("{$out->reasonLabel()} ({$out->letter_number}): {$out->purpose}", 250),
                    'reason' => $out->reason,
                    'attachment_path' => $path,
                    'stock_out_id' => $out->id,
                    'user_id' => Auth::id(),
                ]);

                $out->update([
                    'status' => StockOut::STATUS_DONE,
                    'signed_file_path' => $path,
                    'completed_at' => now(),
                ]);
            });
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($path);

            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('success', 'Surat TTD diunggah. Stok berhasil dikurangi.');
    }

    public function cancel(StockOut $stockOut)
    {
        if (! $stockOut->isWaiting()) {
            return back()->with('error', 'Hanya pengajuan yang menunggu surat TTD yang dapat dibatalkan.');
        }

        $stockOut->update(['status' => StockOut::STATUS_CANCELLED]);

        return back()->with('success', 'Pengajuan dibatalkan.');
    }
}