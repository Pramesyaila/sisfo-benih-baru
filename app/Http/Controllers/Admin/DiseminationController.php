<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Disemination;
use App\Models\Product;
use App\Models\Province;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DiseminationController extends Controller
{
    /**
     * Tampilan pertama: pilih beberapa produk dan jumlahnya.
     */
    public function index(Request $request)
    {
        $categories = $this->categoryTree();

        $products = Product::with(['category.parent.parent'])
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->filled('category'), fn ($query) => $query->whereIn('category_id', $this->categoryIds($request->category)))
            ->when($request->filled('variety'), fn ($query) => $query->whereIn('category_id', $this->categoryIds($request->variety)))
            ->when($request->filled('grade'), fn ($query) => $query->where('category_id', $request->grade))
            ->orderBy('name')
            ->get();

        // Pilihan sebelumnya (draft dari langkah 2 atau input lama yang gagal validasi).
        $selected = collect($this->draftItems())
            ->mapWithKeys(fn ($item) => [(int) $item['product_id'] => (int) $item['qty']])
            ->all();

        if (is_array(old('products'))) {
            $selected = [];
            $oldQty = old('qty', []);

            foreach (old('products') as $id) {
                $selected[(int) $id] = (int) ($oldQty[$id] ?? $oldQty[(int) $id] ?? 1);
            }
        }

        return view('admin.diseminations.index', compact('products', 'categories', 'selected'));
    }

    /**
     * Validasi pilihan produk lalu lanjut ke formulir data surat.
     */
    public function proceed(Request $request)
    {
        $data = $request->validate([
            'products' => ['required', 'array', 'min:1'],
            'products.*' => ['integer', 'distinct', 'exists:products,id'],
            'qty' => ['required', 'array'],
        ], [
            'products.required' => 'Pilih minimal satu produk yang akan didiseminasikan.',
            'products.array' => 'Pilihan produk tidak valid.',
            'products.min' => 'Pilih minimal satu produk yang akan didiseminasikan.',
            'products.*.integer' => 'Pilihan produk tidak valid.',
            'products.*.distinct' => 'Produk yang sama tidak boleh dipilih dua kali.',
            'products.*.exists' => 'Produk yang dipilih tidak ditemukan.',
            'qty.required' => 'Isi jumlah untuk setiap produk yang dipilih.',
        ]);

        $products = Product::whereIn('id', $data['products'])->get()->keyBy('id');
        $errors = [];
        $items = [];

        foreach ($data['products'] as $id) {
            $product = $products->get((int) $id);

            if (! $product) {
                continue;
            }

            $rawQty = $data['qty'][$id] ?? $data['qty'][(int) $id] ?? null;

            if ($rawQty === null || $rawQty === '' || ! is_numeric($rawQty) || (int) $rawQty < 1) {
                $errors["qty.$id"] = "Jumlah untuk {$product->name} minimal 1.";

                continue;
            }

            $qty = (int) $rawQty;

            if ($qty > $product->stock) {
                $errors["qty.$id"] = "Jumlah {$product->name} melebihi stok tersedia ({$product->stock} {$product->packaging_unit}).";

                continue;
            }

            $items[] = ['product_id' => $product->id, 'qty' => $qty];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        session(['disemination_draft' => ['items' => $items]]);

        return redirect()->route('admin.diseminations.letter');
    }

    /**
     * Langkah kedua: isi data surat dan pihak yang bertanda tangan.
     */
    public function letterForm()
    {
        $draftItems = $this->draftItems();

        if (empty($draftItems)) {
            return redirect()->route('admin.diseminations.index')
                ->with('error', 'Pilih minimal satu produk terlebih dahulu.');
        }

        $products = Product::with(['category.parent.parent'])
            ->whereIn('id', array_column($draftItems, 'product_id'))
            ->get()
            ->keyBy('id');

        $rows = [];

        foreach ($draftItems as $item) {
            $product = $products->get((int) $item['product_id']);

            if (! $product) {
                continue;
            }

            $rows[] = ['product' => $product, 'qty' => (int) $item['qty']];
        }

        if (empty($rows)) {
            session()->forget('disemination_draft');

            return redirect()->route('admin.diseminations.index')
                ->with('error', 'Produk yang dipilih sudah tidak tersedia.');
        }

        $provinces = Province::with(['regencies' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('admin.diseminations.letter', compact('rows', 'provinces'));
    }

    /**
     * Simpan surat diseminasi beserta itemnya tanpa mengurangi stok.
     * Stok baru berkurang setelah surat TTD diunggah dan disetujui.
     */
    public function store(Request $request)
    {
        $draftItems = $this->draftItems();

        if (empty($draftItems)) {
            return redirect()->route('admin.diseminations.index')
                ->with('error', 'Sesi pemilihan produk sudah berakhir. Silakan pilih produk kembali.');
        }

        $rules = [
            'letter_number' => ['nullable', 'string', 'max:255'],
            'sifat' => ['nullable', 'string', 'max:255'],
            'hal' => ['nullable', 'string', 'max:255'],
            'event_date' => ['required', 'date'],
            'province_id' => ['required', 'exists:provinces,id'],
            'regency_id' => [
                'required',
                Rule::exists('regencies', 'id')->where(
                    fn ($query) => $query->where('province_id', $request->input('province_id'))
                ),
            ],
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
            'request_number' => ['nullable', 'string', 'max:255'],
            'requester_name' => ['nullable', 'string', 'max:255'],
            'division' => ['nullable', 'string', 'max:255'],
            'pj_name' => ['nullable', 'string', 'max:255'],
            'pj_nip' => ['nullable', 'string', 'max:30'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'manager_nip' => ['nullable', 'string', 'max:30'],
            'warehouse_officer_name' => ['nullable', 'string', 'max:255'],
            'warehouse_officer_nip' => ['nullable', 'string', 'max:30'],
        ];

        $attributes = [
            'letter_number' => 'nomor surat',
            'sifat' => 'sifat surat',
            'hal' => 'hal surat',
            'event_date' => 'tanggal surat',
            'province_id' => 'provinsi distribusi',
            'regency_id' => 'kabupaten/kota distribusi',
            'first_name' => 'nama Pihak Pertama',
            'first_position' => 'jabatan Pihak Pertama',
            'first_address' => 'alamat Pihak Pertama',
            'first_nip' => 'NIP Pihak Pertama',
            'second_name' => 'nama Pihak Kedua',
            'second_position' => 'jabatan Pihak Kedua',
            'second_address' => 'alamat Pihak Kedua',
            'second_nip' => 'NIP Pihak Kedua',
            'knows_name' => 'nama yang mengetahui/menyetujui',
            'knows_position' => 'jabatan yang mengetahui/menyetujui',
            'knows_nip' => 'NIP yang mengetahui/menyetujui',
            'request_number' => 'nomor permintaan',
            'requester_name' => 'nama pemohon',
            'division' => 'divisi',
            'pj_name' => 'nama Penanggung Jawab Kegiatan',
            'pj_nip' => 'NIP Penanggung Jawab Kegiatan',
            'manager_name' => 'nama Manajer Gudang dan Pemasaran',
            'manager_nip' => 'NIP Manajer Gudang dan Pemasaran',
            'warehouse_officer_name' => 'nama Petugas Gudang Benih',
            'warehouse_officer_nip' => 'NIP Petugas Gudang Benih',
        ];

        $data = $request->validate($rules, [
            'province_id.required' => 'Pilih provinsi untuk distribusi diseminasi.',
            'province_id.exists' => 'Provinsi yang dipilih tidak valid.',
            'regency_id.required' => 'Pilih kabupaten/kota untuk distribusi diseminasi.',
            'regency_id.exists' => 'Kabupaten/kota yang dipilih tidak sesuai dengan provinsi.',
        ], $attributes);

        try {
            $disemination = DB::transaction(function () use ($data, $draftItems) {
                $productIds = array_map(fn ($item) => (int) $item['product_id'], $draftItems);
                $products = Product::whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // Stok belum dikurangi, tetapi surat hanya boleh dibuat
                // bila stok saat ini cukup untuk memenuhi seluruh item.
                foreach ($draftItems as $item) {
                    $product = $products->get((int) $item['product_id']);

                    if (! $product) {
                        throw new RuntimeException('Salah satu produk yang dipilih sudah tidak tersedia.');
                    }

                    if ((int) $item['qty'] > $product->stock) {
                        throw new RuntimeException("Stok {$product->name} tidak mencukupi (tersisa {$product->stock} {$product->packaging_unit}).");
                    }
                }

                if (blank($data['warehouse_officer_name'] ?? null)) {
                    $data['warehouse_officer_name'] = Auth::user()->name;
                }

                if (blank($data['hal'] ?? null)) {
                    $data['hal'] = Disemination::DEFAULT_HAL;
                }

                $data['status'] = Disemination::STATUS_WAITING_SIGNED;
                $data['created_by'] = Auth::id();

                $disemination = Disemination::create($data);

                if (blank($disemination->letter_number)) {
                    $disemination->update([
                        'letter_number' => sprintf(
                            'B-%04d/TP.030/H/%d/%d',
                            $disemination->id,
                            $disemination->event_date->month,
                            $disemination->event_date->year
                        ),
                    ]);
                }

                foreach ($draftItems as $item) {
                    $product = $products->get((int) $item['product_id']);

                    $disemination->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'qty' => (int) $item['qty'],
                        'unit' => $product->packaging_unit,
                    ]);
                }

                return $disemination;
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        session()->forget('disemination_draft');

        return redirect()->route('admin.diseminations.show', $disemination)
            ->with('success', "Surat diseminasi {$disemination->letter_number} berhasil dibuat. Cetak dan tanda tangani surat, lalu unggah surat TTD melalui menu Surat Diseminasi. Stok belum dikurangi.");
    }

    /**
     * Unggah salinan surat yang sudah ditandatangani. Stok belum berkurang.
     */
    public function uploadSigned(Request $request, Disemination $disemination)
    {
        if (! $disemination->isWaitingSigned()) {
            return back()->with('error', 'Surat diseminasi ini sudah tidak menunggu surat TTD.');
        }

        $request->validate([
            'signed_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'signed_file.required' => 'Pilih file surat yang sudah ditandatangani.',
            'signed_file.mimes' => 'File surat harus berupa PDF, JPG, atau PNG.',
            'signed_file.max' => 'Ukuran file surat maksimal 2 MB.',
        ]);

        $path = $request->file('signed_file')->store('disemination-proofs', 'local');

        try {
            DB::transaction(function () use ($disemination, $path) {
                $locked = Disemination::whereKey($disemination->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isWaitingSigned()) {
                    throw new RuntimeException('Surat diseminasi ini sudah tidak menunggu surat TTD.');
                }

                $locked->update([
                    'signed_file_path' => $path,
                    'signed_uploaded_at' => now(),
                    'status' => Disemination::STATUS_AWAITING_APPROVAL,
                ]);
            });
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($path);

            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('success', 'Surat TTD diseminasi berhasil diunggah. Menunggu persetujuan sebelum stok dikurangi.');
    }

    /**
     * Setujui surat diseminasi: kurangi stok seluruh item dan catat mutasinya.
     */
    public function approve(Disemination $disemination)
    {
        try {
            DB::transaction(function () use ($disemination) {
                $locked = Disemination::whereKey($disemination->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isAwaitingApproval()) {
                    throw new RuntimeException('Hanya surat yang sudah diunggah dan menunggu persetujuan yang dapat disetujui.');
                }

                if (! $locked->signed_file_path || ! Storage::disk('local')->exists($locked->signed_file_path)) {
                    throw new RuntimeException('File surat TTD tidak ditemukan. Unggah ulang surat sebelum menyetujui.');
                }

                $items = $locked->items()->get();

                if ($items->isEmpty()) {
                    throw new RuntimeException('Surat diseminasi tidak memiliki item produk.');
                }

                $productIds = $items->pluck('product_id')->filter()->unique()->values();
                $products = Product::whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // Validasi seluruh item lebih dulu agar tidak ada stok yang terlanjur berubah.
                foreach ($items as $item) {
                    $product = $products->get((int) $item->product_id);

                    if (! $product) {
                        throw new RuntimeException("Produk {$item->product_name} sudah tidak tersedia.");
                    }

                    if ((int) $item->qty > $product->stock) {
                        throw new RuntimeException("Stok {$product->name} tidak mencukupi (tersisa {$product->stock} {$product->packaging_unit}).");
                    }
                }

                foreach ($items as $item) {
                    $product = $products->get((int) $item->product_id);
                    $qty = (int) $item->qty;
                    $before = $product->stock;
                    $after = $before - $qty;

                    $product->update(['stock' => $after]);

                    StockTransaction::create([
                        'product_id' => $product->id,
                        'type' => 'keluar',
                        'qty' => $qty,
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'note' => Str::limit("Diseminasi ({$locked->letter_number}): {$locked->second_name}", 250),
                        'reason' => 'diseminasi',
                        'attachment_path' => $locked->signed_file_path,
                        'disemination_id' => $locked->id,
                        'user_id' => Auth::id(),
                    ]);
                }

                $locked->update([
                    'status' => Disemination::STATUS_DONE,
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Diseminasi {$disemination->letter_number} disetujui. Stok produk telah dikurangi.");
    }

    /**
     * Batalkan surat yang belum disetujui. Stok tidak berubah.
     */
    public function cancel(Disemination $disemination)
    {
        if (! $disemination->canBeCancelled()) {
            return back()->with('error', 'Hanya surat yang belum disetujui yang dapat dibatalkan.');
        }

        try {
            DB::transaction(function () use ($disemination) {
                $locked = Disemination::whereKey($disemination->id)->lockForUpdate()->firstOrFail();

                if (! $locked->canBeCancelled()) {
                    throw new RuntimeException('Hanya surat yang belum disetujui yang dapat dibatalkan.');
                }

                $locked->update(['status' => Disemination::STATUS_CANCELLED]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Surat diseminasi {$disemination->letter_number} dibatalkan. Stok tidak berubah.");
    }

    /**
     * Tampilkan file surat TTD yang sudah diunggah.
     */
    public function signedFile(Disemination $disemination)
    {
        abort_unless(
            $disemination->signed_file_path && Storage::disk('local')->exists($disemination->signed_file_path),
            404
        );

        return Storage::disk('local')->response($disemination->signed_file_path);
    }

    /**
     * Fitur Surat Diseminasi: daftar surat untuk diunggah TTD dan disetujui.
     */
    public function letters(Request $request)
    {
        $diseminations = Disemination::withCount('items')
            ->with(['approvedBy', 'province', 'regency'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest('event_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.diseminations.letters', compact('diseminations'));
    }

    public function history(Request $request)
    {
        $diseminations = Disemination::withCount('items')
            ->with(['creator', 'approvedBy', 'province', 'regency'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%' . $request->q . '%';
                $query->where(fn ($inner) => $inner
                    ->where('letter_number', 'like', $keyword)
                    ->orWhere('second_name', 'like', $keyword)
                    ->orWhere('first_name', 'like', $keyword));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest('event_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.diseminations.history', compact('diseminations'));
    }

    public function show(Disemination $disemination)
    {
        $disemination->load(['items', 'creator', 'approvedBy', 'province', 'regency']);

        return view('admin.diseminations.show', compact('disemination'));
    }

    public function printBast(Disemination $disemination)
    {
        $disemination->load(['items', 'creator']);

        return view('admin.diseminations.print-bast', compact('disemination'));
    }

    public function printFormulir(Disemination $disemination)
    {
        $disemination->load(['items', 'creator']);

        return view('admin.diseminations.print-formulir', compact('disemination'));
    }

    public function printLampiran(Disemination $disemination)
    {
        $disemination->load(['items.product.category.parent', 'creator']);

        return view('admin.diseminations.print-lampiran', compact('disemination'));
    }

    /**
     * Item draft (pilihan produk dari langkah 1).
     *
     * @return array<int, array{product_id: int, qty: int}>
     */
    protected function draftItems(): array
    {
        $draft = session('disemination_draft', []);
        $items = $draft['items'] ?? null;

        return is_array($items) ? $items : [];
    }

    protected function categoryTree()
    {
        return Category::whereNull('parent_id')
            ->with('children.children')
            ->orderBy('name')
            ->get();
    }

    /**
     * ID kategori beserta seluruh turunannya, dipakai untuk filter.
     *
     * @return array<int>
     */
    protected function categoryIds(mixed $id): array
    {
        if (blank($id)) {
            return [];
        }

        return Category::find($id)?->descendantsAndSelfIds() ?? [];
    }
}
