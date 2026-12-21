<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Category, Disemination, Product, Province, StockTransaction};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

class DiseminationController extends Controller
{
    public function index()
    {
        $categories = Category::whereNull('parent_id')->with('children.children')->orderBy('name')->get();
        // Semua produk dikirim; filter dilakukan di browser agar centang tidak hilang.
        $products = Product::with('category.parent.parent')->orderBy('name')->get();
        $draft = session('disemination_draft.items', []);

        return view('admin.diseminations.index', compact('products', 'categories', 'draft'));
    }

    public function uploadRequest(Request $request)
    {
        $request->validate(['request_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048']]);
        if ($old = session('disemination_request.path')) {
            Storage::disk('local')->delete($old);
        }
        $file = $request->file('request_file');
        session(['disemination_request' => [
            'path' => $file->store('disemination-requests', 'local'),
            'name' => $file->getClientOriginalName(),
        ]]);

        return redirect()->route('admin.diseminations.index')->with('success', 'Surat permohonan diunggah.');
    }

    public function cancelRequest()
    {
        if ($old = session('disemination_request.path')) {
            Storage::disk('local')->delete($old);
        }
        session()->forget(['disemination_request', 'disemination_draft']);

        return redirect()->route('admin.diseminations.index');
    }

    public function proceed(Request $request)
    {
        if (! session('disemination_request')) {
            return redirect()->route('admin.diseminations.index')->with('error', 'Unggah surat permohonan terlebih dahulu.');
        }
        $data = $request->validate([
            'groups' => ['required', 'array'],
            'groups.*.name' => ['nullable', 'string', 'max:255'],
            'groups.*.items' => ['required', 'array'],
            'groups.*.items.*' => ['required', 'integer', 'min:1'],
        ], ['groups.required' => 'Pilih minimal satu produk.', 'groups.*.items.required' => 'Setiap kelompok tani harus punya produk.']);

        $items = [];
        foreach ($data['groups'] as $group) {
            foreach ($group['items'] as $id => $qty) {
                $items[] = ['product_id' => (int) $id, 'qty' => (int) $qty, 'group' => $group['name'] ?? null];
            }
        }
        $this->checkStock($items);
        session(['disemination_draft' => ['items' => $items]]);

        return redirect()->route('admin.diseminations.letter');
    }

    public function letterForm()
    {
        $items = session('disemination_draft.items', []);
        if (! session('disemination_request') || ! $items) {
            return redirect()->route('admin.diseminations.index')->with('error', 'Unggah permohonan dan pilih produk dahulu.');
        }
        $products = Product::with('category.parent.parent')->findMany(array_column($items, 'product_id'))->keyBy('id');
        $rows = collect($items)->filter(fn ($i) => $products->has($i['product_id']))
            ->map(fn ($i) => ['product' => $products[$i['product_id']], 'qty' => $i['qty'], 'group' => $i['group'] ?? null]);

        return $this->letterView($rows, null);
    }

    public function edit(Disemination $disemination)
    {
        abort_unless($disemination->canBeCancelled(), 403);
        $rows = $disemination->items()->with('product')->get()->filter(fn ($i) => $i->product)
            ->map(fn ($i) => ['product' => $i->product, 'qty' => $i->qty, 'group' => $i->kelompok_tani]);

        return $this->letterView($rows, $disemination);
    }

    public function store(Request $request)
    {
        $items = session('disemination_draft.items', []);
        if (! session('disemination_request') || ! $items) {
            return redirect()->route('admin.diseminations.index')->with('error', 'Sesi berakhir, ulangi dari awal.');
        }
        $data = $this->validateLetter($request);
        $this->checkStock($items);

        $disemination = DB::transaction(function () use ($data, $items) {
            $disemination = Disemination::create($data + [
                'request_file_path' => session('disemination_request.path'),
                'status' => Disemination::STATUS_WAITING_SIGNED,
                'created_by' => Auth::id(),
                'second_name' => '', 'second_position' => '', 'second_address' => '',
                'knows_name' => '', 'knows_position' => '',
            ]);
            if (blank($disemination->letter_number)) {
                $disemination->update(['letter_number' => sprintf('B-%04d/TP.030/H/%d/%d',
                    $disemination->id, $disemination->event_date->month, $disemination->event_date->year)]);
            }
            $products = Product::findMany(array_column($items, 'product_id'))->keyBy('id');
            foreach ($items as $item) {
                $product = $products[$item['product_id']];
                $disemination->items()->create([
                    'product_id' => $product->id, 'product_name' => $product->name,
                    'qty' => $item['qty'], 'unit' => $product->packaging_unit, 'kelompok_tani' => $item['group'] ?? null,
                ]);
            }

            return $disemination;
        });
        session()->forget(['disemination_draft', 'disemination_request']);

        return redirect()->route('admin.diseminations.show', $disemination)->with('success', 'Permohonan disimpan. Lengkapi dokumennya di bawah.');
    }

    public function update(Request $request, Disemination $disemination)
    {
        abort_unless($disemination->canBeCancelled(), 403);
        $data = $this->validateLetter($request);
        $data['letter_number'] = $data['letter_number'] ?: $disemination->letter_number;
        $this->saveAndReset($disemination, $data, array_keys(Disemination::SIGNED));

        return redirect()->route('admin.diseminations.show', $disemination)->with('success', 'Data persetujuan diperbarui.');
    }

    public function saveDoc(Request $request, Disemination $disemination, string $doc)
    {
        abort_unless(in_array($doc, ['bast', 'formulir'])
    && ($disemination->canBeCancelled() || ($doc === 'formulir' && $disemination->isDone())), 403);
        $rules = [];
        foreach (Disemination::FORMS[$doc] as $field => $label) {
            $required = $doc === 'bast' && ! str_ends_with($field, '_nip');
            $rules[$field] = [$required ? 'required' : 'nullable', 'string', 'max:500'];
        }
        $this->saveAndReset($disemination, $request->validate($rules), [$doc]);

        return back()->with('success', 'Data tersimpan. Silakan cetak.');
    }

    public function uploadSigned(Request $request, Disemination $disemination)
{
    $request->validate([
        'doc' => ['required', Rule::in(array_keys(Disemination::SIGNED))],
        'signed_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
    ]);

    $formulirSusulan = $disemination->isDone() && $request->doc === 'formulir';

    if (! $disemination->canBeCancelled() && ! $formulirSusulan) {
        return back()->with('error', 'Surat ini sudah tidak bisa diubah.');
    }

    $column = Disemination::SIGNED[$request->doc];
    $disemination->$column = $request->file('signed_file')->store('disemination-proofs', 'local');
    $disemination->signed_uploaded_at = now();
    $disemination->save();

    if (! $disemination->isDone() && $disemination->isFullySigned()) {
        return $this->approve($disemination); // otomatis disetujui
    }

    return back()->with('success', 'Surat TTD berhasil diunggah.');
}

    public function approve(Disemination $disemination)
    {
        DB::transaction(function () use ($disemination) {
            $locked = Disemination::whereKey($disemination->id)->lockForUpdate()->firstOrFail();
            if (! $locked->canBeCancelled() || ! $locked->isFullySigned()) {
                throw ValidationException::withMessages(['status' => 'Surat belum siap disetujui.']);
            }
            $items = $locked->items()->get();
            $products = Product::whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $this->checkStock($items->toArray());

            foreach ($items as $item) {
                $product = $products[$item->product_id];
                $before = $product->stock;
                $product->update(['stock' => $before - $item->qty]);
                StockTransaction::create([
                    'product_id' => $product->id, 'type' => 'keluar', 'qty' => $item->qty,
                    'stock_before' => $before, 'stock_after' => $product->stock,
                    'note' => Str::limit("Diseminasi ({$locked->letter_number}): " . ($item->kelompok_tani ?: $locked->second_name), 250),
                    'reason' => 'diseminasi', 'attachment_path' => $locked->signed_file_path,
                    'disemination_id' => $locked->id, 'user_id' => Auth::id(),
                ]);
            }
            $locked->update(['status' => Disemination::STATUS_DONE, 'approved_by' => Auth::id(), 'approved_at' => now()]);
        });

        return back()->with('success', 'Disetujui. Stok produk telah dikurangi.');
    }

    public function cancel(Disemination $disemination)
    {
        if (! $disemination->canBeCancelled()) {
            return back()->with('error', 'Surat ini tidak bisa dibatalkan.');
        }
        $disemination->update(['status' => Disemination::STATUS_CANCELLED]);

        return back()->with('success', 'Surat dibatalkan. Stok tidak berubah.');
    }

    public function signedFile(Request $request, Disemination $disemination)
    {
        return $this->serve($disemination->{Disemination::SIGNED[$request->query('doc', 'bast')] ?? 'signed_file_path'});
    }

    public function requestFile(Disemination $disemination)
    {
        return $this->serve($disemination->request_file_path);
    }

    public function letters(Request $request)
{
    $diseminations = $this->listing($request)
        ->where('status', Disemination::STATUS_WAITING_SIGNED)
        ->paginate(10)->withQueryString();

    return view('admin.diseminations.letters', compact('diseminations'));
}

public function history(Request $request)
{
    $diseminations = $this->listing($request)
        ->whereIn('status', [Disemination::STATUS_DONE, Disemination::STATUS_CANCELLED])
        ->paginate(10)->withQueryString();

    $provinces = Province::orderBy('name')->get();
    $products = Product::orderBy('name')->get();

    return view('admin.diseminations.history', compact('diseminations', 'provinces', 'products'));
}

    public function show(Disemination $disemination)
    {
        $disemination->load(['items', 'creator', 'approvedBy', 'province', 'regency']);

        return view('admin.diseminations.show', compact('disemination'));
    }

    public function printBast(Disemination $disemination)
    {
        return view('admin.diseminations.print-bast', ['disemination' => $disemination->load('items', 'creator')]);
    }

    public function printFormulir(Disemination $disemination)
    {
        return view('admin.diseminations.print-formulir', ['disemination' => $disemination->load('items', 'creator')]);
    }

    public function printLampiran(Disemination $disemination)
    {
        return view('admin.diseminations.print-lampiran', ['disemination' => $disemination->load('items.product.category.parent', 'creator')]);
    }

    private function listing(Request $request)
    {
        return Disemination::withCount('items')->with(['creator', 'approvedBy', 'province', 'regency'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $key = '%' . $request->q . '%';
                $query->where(fn ($w) => $w->where('letter_number', 'like', $key)
                    ->orWhere('second_name', 'like', $key)->orWhere('kepada', 'like', $key));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('province'), fn ($query) => $query->where('province_id', $request->province))
->when($request->filled('product'), fn ($query) => $query->whereHas('items', fn ($items) => $items->where('product_id', $request->product)))
            ->latest('event_date')->latest('id');
    }

    private function letterView($rows, ?Disemination $disemination)
    {
        $provinces = Province::with(['regencies' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();

        return view('admin.diseminations.letter', compact('rows', 'provinces', 'disemination'));
    }

    private function validateLetter(Request $request): array
    {
        $data = $request->validate([
            'letter_number' => ['nullable', 'string', 'max:255'],
            'sifat' => ['nullable', 'string', 'max:255'],
            'hal' => ['nullable', 'string', 'max:255'],
            'event_date' => ['required', 'date'],
            'kepada' => ['required', 'string', 'max:500'],
            'contact_person' => ['required', 'string', 'max:255'],
            'request_number' => ['nullable', 'string', 'max:255'],
            'province_id' => ['required', 'exists:provinces,id'],
            'regency_id' => ['required', Rule::exists('regencies', 'id')->where('province_id', $request->province_id)],
            'first_name' => ['required', 'string', 'max:255'],
            'first_position' => ['required', 'string', 'max:255'],
            'first_address' => ['required', 'string', 'max:500'],
            'first_nip' => ['nullable', 'string', 'max:30'],
        ]);
        $data['hal'] = $data['hal'] ?: Disemination::DEFAULT_HAL;

        return $data;
    }

    // Data berubah berarti surat TTD lama tidak berlaku lagi.
    private function saveAndReset(Disemination $disemination, array $data, array $docs): void
    {
        $disemination->fill($data);
        if ($disemination->isDirty()) {
            foreach ($docs as $doc) {
                $disemination->{Disemination::SIGNED[$doc]} = null;
            }
        }
        $this->syncStatus($disemination);
    }

   private function syncStatus(Disemination $d): void
{
    $d->save();
}

    private function checkStock(array $items): void
    {
        foreach (collect($items)->groupBy('product_id') as $id => $rows) {
            $product = Product::find($id);
            if (! $product || $rows->sum('qty') > $product->stock) {
                throw ValidationException::withMessages(['stock' => 'Stok tidak mencukupi: ' . ($product->name ?? 'produk tidak tersedia')]);
            }
        }
    }

    private function serve(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}