<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Province;
use App\Models\StockTransaction;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $categories = $this->categoryTree();
        $hasFilter = $request->hasAny(['q', 'category', 'variety', 'grade']);

        $baseQuery = Product::with(['category.parent.parent'])
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->filled('category'), fn ($query) => $query->whereIn('category_id', $this->categoryIds($request->category)))
            ->when($request->filled('variety'), fn ($query) => $query->whereIn('category_id', $this->categoryIds($request->variety)))
            ->when($request->filled('grade'), fn ($query) => $query->where('category_id', $request->grade))
            ->orderBy('name');

        // Tiap kategori induk memiliki box daftar produknya sendiri.
        $categoryGroups = $categories->map(function (Category $category) use ($baseQuery) {
            $products = (clone $baseQuery)
                ->whereIn('category_id', $category->descendantsAndSelfIds())
                ->paginate(10, ['*'], 'page_' . $category->id)
                ->withQueryString();

            return [
                'category' => $category,
                'products' => $products,
            ];
        });

        if ($hasFilter) {
            $categoryGroups = $categoryGroups
                ->filter(fn ($group) => $group['products']->total() > 0)
                ->values();
        }

        return view('admin.stock.index', compact('categories', 'categoryGroups', 'hasFilter'));
    }

    public function history(Request $request)
    {
        $transactions = StockTransaction::with(['product.category.parent.parent', 'user', 'stockOut.regency.province', 'order.user', 'order.completionReceipt', 'disemination'])
            ->when($request->filled('product_id'), fn ($query) => $query->where('product_id', $request->product_id))
            ->when($request->filled('category'), fn ($query) => $query->whereHas('product', fn ($product) => $product->whereIn('category_id', $this->categoryIds($request->category))))
            ->when($request->filled('variety'), fn ($query) => $query->whereHas('product', fn ($product) => $product->whereIn('category_id', $this->categoryIds($request->variety))))
            ->when($request->filled('grade'), fn ($query) => $query->whereHas('product', fn ($product) => $product->where('category_id', $request->grade)))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->type))
            ->when($request->filled('reason'), function ($query) use ($request) {
    return match ($request->reason) {
        'terjual' => $query->where('type', 'keluar')->whereNotNull('order_id'),
        'diseminasi', 'mati' => $query->where('reason', $request->reason),
        default => $query,
    };
})
->when($request->filled('province_id'), fn ($query) => $query->whereHas('stockOut.regency', fn ($r) => $r->where('province_id', $request->province_id)))
->when($request->filled('regency_id'), fn ($query) => $query->whereHas('stockOut', fn ($s) => $s->where('regency_id', $request->regency_id)))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->to))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.stock.history', [
            'transactions' => $transactions,
            'products' => Product::with('category.parent.parent')->orderBy('name')->get(),
            'categories' => $this->categoryTree(),
            'provinces' => Province::with(['regencies' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
        ]);
    }

    public function storeIn(Request $request, Product $product)
    {
        $data = $request->validate([
    'qty' => ['required', 'integer', 'min:1'],
    'note' => ['required', 'string', 'max:1000'],
    'attachment' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
]);

$path = $request->file('attachment')->store('stock-proofs', 'local');

try {
    DB::transaction(function () use ($product, $data, $path) {
        $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        $before = $lockedProduct->stock;
        $after = $before + $data['qty'];

        $lockedProduct->update(['stock' => $after]);

        StockTransaction::create([
            'product_id' => $lockedProduct->id,
            'type' => 'masuk',
            'qty' => $data['qty'],
            'stock_before' => $before,
            'stock_after' => $after,
            'note' => $data['note'],
            'attachment_path' => $path,
            'user_id' => Auth::id(),
        ]);
    });
} catch (\Throwable $e) {
    // Hindari file yatim bila transaksi database gagal.
    Storage::disk('local')->delete($path);
    throw $e;
}

        return back()->with('success', "Stok {$product->name} berhasil ditambahkan.");
    }

    public function storeOut(Request $request, Product $product)
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
            'note' => ['required', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($product, $data) {
                $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

                if ($data['qty'] > $lockedProduct->stock) {
                    throw new RuntimeException('Jumlah stok keluar melebihi stok yang tersedia.');
                }

                $before = $lockedProduct->stock;
                $after = $before - $data['qty'];
                $lockedProduct->update(['stock' => $after]);

                StockTransaction::create([
                    'product_id' => $lockedProduct->id,
                    'type' => 'keluar',
                    'qty' => $data['qty'],
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'note' => $data['note'],
                    'user_id' => Auth::id(),
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Stok {$product->name} berhasil dikurangi.");
    }
    public function attachment(StockTransaction $transaction)
{
    abort_unless(
        $transaction->attachment_path && Storage::disk('local')->exists($transaction->attachment_path),
        404
    );

    return Storage::disk('local')->response($transaction->attachment_path);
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
     * Id tidak dikenal menghasilkan array kosong (tidak ada produk cocok).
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