<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Province;
use App\Models\StockOut;
use App\Models\StockOutPhoto;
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
        $stockOuts = StockOut::with(['product.category.parent.parent', 'regency.province', 'requester', 'approvedBy', 'transaction', 'photos'])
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

        // Produk kategori Ayam KUB memakai form Berita Acara kematian khusus.
        if ($product->canBeDeclaredDead()) {
            return view('admin.stock.out-create-death', compact('product'));
        }

        return view('admin.stock.out-create', [
            'product' => $product,
            'provinces' => Province::with(['regencies' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'canDeclareDead' => false,
        ]);
    }

    public function store(Request $request, Product $product)
    {
        if ($product->canBeDeclaredDead()) {
            return $this->storeDeath($request, $product);
        }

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

    /**
     * Simpan pengajuan produk mati untuk kategori Ayam KUB.
     * Stok belum berkurang sampai surat TTD diunggah dan disetujui.
     */
    protected function storeDeath(Request $request, Product $product)
    {
        $data = $request->validate([
            'letter_number' => ['nullable', 'string', 'max:255'],
            'letter_date' => ['required', 'date'],
            'first_name' => ['required', 'string', 'max:255'],
            'first_nip' => ['required', 'string', 'max:30'],
            'first_position' => ['required', 'string', 'max:255'],
            'death_location' => ['required', 'string', 'max:255'],
            'qty' => ['required', 'integer', 'min:1'],
            'death_cause' => ['required', 'string', 'max:1000'],
            'death_symptoms' => ['required', 'string', 'max:1000'],
            'death_action' => ['required', 'string', 'max:1000'],
        ], [
            'letter_date.required' => 'Tanggal surat wajib diisi.',
            'first_name.required' => 'Nama wajib diisi.',
            'first_nip.required' => 'NIP wajib diisi.',
            'first_position.required' => 'Jabatan wajib diisi.',
            'death_location.required' => 'Lokasi kematian wajib diisi.',
            'qty.required' => 'Jumlah ekor wajib diisi.',
            'qty.min' => 'Jumlah ekor minimal 1.',
            'death_cause.required' => 'Penyebab kematian wajib diisi.',
            'death_symptoms.required' => 'Gejala sebelum kematian wajib diisi.',
            'death_action.required' => 'Tindakan selanjutnya wajib diisi.',
        ]);

        try {
            $stockOut = DB::transaction(function () use ($data, $product) {
                $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

                if ($data['qty'] > $lockedProduct->stock) {
                    throw new RuntimeException('Jumlah stok keluar melebihi stok yang tersedia.');
                }

                $stockOut = StockOut::create([
                    'product_id' => $lockedProduct->id,
                    'reason' => 'mati',
                    'qty' => $data['qty'],
                    'status' => StockOut::STATUS_WAITING,
                    // Nomor resmi bisa diisi manual; kosong = dibuat otomatis.
                    'letter_number' => ($data['letter_number'] ?? null) ?: null,
                    'letter_date' => $data['letter_date'],
                    'purpose' => "Kematian {$lockedProduct->name} di {$data['death_location']}",
                    'death_location' => $data['death_location'],
                    'death_cause' => $data['death_cause'],
                    'death_symptoms' => $data['death_symptoms'],
                    'death_action' => $data['death_action'],
                    // Kolom lama tetap diisi dari penanda tangan Berita Acara.
                    'signer_name' => $data['first_name'],
                    'signer_position' => $data['first_position'],
                    'first_name' => $data['first_name'],
                    'first_nip' => $data['first_nip'],
                    'first_position' => $data['first_position'],
                    'requested_by' => Auth::id(),
                ]);

                if (blank($stockOut->letter_number)) {
                    $date = \Illuminate\Support\Carbon::parse($data['letter_date']);

                    $stockOut->update([
                        'letter_number' => sprintf(
                            'B-%03d/PL.310/H.%02d/%d',
                            $stockOut->id,
                            $date->month,
                            $date->year
                        ),
                    ]);
                }

                return $stockOut;
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.stock.outs.photos', $stockOut)
            ->with('success', 'Berita acara kematian berhasil dibuat. Unggah foto dokumentasi pada halaman berikutnya.');
    }

    public function print(StockOut $stockOut)
    {
        $stockOut->load(['product.category.parent.parent', 'regency.province', 'requester', 'photos']);

        if ($stockOut->isDeath()) {
            return view('admin.stock.print-death', compact('stockOut'));
        }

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

                $out->update([
                    'status' => StockOut::STATUS_AWAITING_APPROVAL,
                    'signed_file_path' => $path,
                    'signed_uploaded_at' => now(),
                ]);
            });
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($path);

            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('success', 'Surat TTD diunggah. Pengajuan menunggu persetujuan sebelum stok dikurangi.');
    }

    /**
     * Setujui pengajuan yang surat TTD-nya sudah diunggah, lalu kurangi stok.
     */
    public function approve(StockOut $stockOut)
    {
        try {
            DB::transaction(function () use ($stockOut) {
                $out = StockOut::whereKey($stockOut->id)->lockForUpdate()->firstOrFail();

                if (! $out->isAwaitingApproval()) {
                    throw new RuntimeException('Hanya pengajuan yang menunggu persetujuan yang dapat disetujui.');
                }

                if (! $out->signed_file_path || ! Storage::disk('local')->exists($out->signed_file_path)) {
                    throw new RuntimeException('File surat TTD tidak ditemukan. Unggah ulang surat sebelum menyetujui.');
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
                    'attachment_path' => $out->signed_file_path,
                    'stock_out_id' => $out->id,
                    'user_id' => Auth::id(),
                ]);

                $out->update([
                    'status' => StockOut::STATUS_DONE,
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                    'completed_at' => now(),
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pengajuan {$stockOut->letter_number} disetujui. Stok berhasil dikurangi.");
    }

    /**
     * Tampilkan file surat TTD yang sudah diunggah.
     */
    public function signedFile(StockOut $stockOut)
    {
        abort_unless(
            $stockOut->signed_file_path && Storage::disk('local')->exists($stockOut->signed_file_path),
            404
        );

        return Storage::disk('local')->response($stockOut->signed_file_path);
    }

    /**
     * Halaman Lampiran : Dokumentasi Berita Acara (unggah beberapa foto).
     */
    public function photos(StockOut $stockOut)
    {
        if (! $stockOut->isDeath()) {
            return redirect()->route('admin.stock.outs.index')
                ->with('error', 'Lampiran dokumentasi hanya tersedia untuk pengajuan produk mati (Ayam KUB).');
        }

        $stockOut->load(['product.category.parent.parent', 'photos']);

        return view('admin.stock.outs-photos', compact('stockOut'));
    }

    public function uploadPhotos(Request $request, StockOut $stockOut)
    {
        if (! $stockOut->isDeath()) {
            return back()->with('error', 'Lampiran dokumentasi hanya tersedia untuk pengajuan produk mati (Ayam KUB).');
        }

        if ($stockOut->isCancelled()) {
            return back()->with('error', 'Pengajuan yang dibatalkan tidak dapat diubah.');
        }

        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:12'],
            'photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photos.required' => 'Pilih minimal satu foto dokumentasi.',
            'photos.array' => 'Pilihan foto tidak valid.',
            'photos.min' => 'Pilih minimal satu foto dokumentasi.',
            'photos.max' => 'Maksimal 12 foto dalam satu kali unggah.',
            'photos.*.mimes' => 'Foto harus berupa JPG, JPEG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $stockOut, &$storedPaths) {
                foreach ($request->file('photos') as $file) {
                    $path = $file->store('stock-out-photos', 'local');
                    $storedPaths[] = $path;

                    $stockOut->photos()->create([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        return back()->with('success', count($storedPaths) . ' foto dokumentasi berhasil diunggah.');
    }

    public function photo(StockOutPhoto $photo)
    {
        abort_unless($photo->existsOnDisk(), 404);

        return Storage::disk('local')->response($photo->file_path);
    }

    public function deletePhoto(StockOutPhoto $photo)
    {
        if ($photo->stockOut?->isCancelled()) {
            return back()->with('error', 'Pengajuan yang dibatalkan tidak dapat diubah.');
        }

        $path = $photo->file_path;
        $photo->delete();

        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return back()->with('success', 'Foto dokumentasi berhasil dihapus.');
    }

    public function cancel(StockOut $stockOut)
    {
        if (! $stockOut->canBeCancelled()) {
            return back()->with('error', 'Hanya pengajuan yang belum disetujui yang dapat dibatalkan.');
        }

        $stockOut->update(['status' => StockOut::STATUS_CANCELLED]);

        return back()->with('success', 'Pengajuan dibatalkan. Stok tidak berubah.');
    }
}