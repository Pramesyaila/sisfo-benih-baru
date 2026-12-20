@extends('layouts.admin')

@section('title', 'Diseminasi')

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-4">
    <div>
        <h2 class="text-lg font-bold text-primary-dark">Diseminasi</h2>
        <p class="text-sm text-gray-500 mt-1">Pilih produk dan tentukan jumlah yang akan dikeluarkan tanpa pembayaran melalui surat diseminasi. Stok belum berkurang saat surat dibuat; stok berkurang setelah surat TTD diunggah dan disetujui di menu Surat Diseminasi.</p>
    </div>
    <a href="{{ route('admin.diseminations.history') }}" class="bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">Riwayat Diseminasi</a>
</div>

<form method="GET" id="stock-filter" class="mb-4 flex flex-wrap gap-2 bg-white p-4 rounded-xl border border-gray-100">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari produk..." class="rounded-md border-gray-300 px-3 py-2 border text-sm">
    <select name="category" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
        <option value="">Semua Kategori</option>
        @foreach($categories as $cat)
            <option value="{{ $cat->id }}" data-graded="{{ $cat->isGradedRoot() ? '1' : '0' }}" @selected(request('category') == $cat->id)>{{ $cat->name }}</option>
        @endforeach
    </select>
    <select name="variety" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
        <option value="">Semua Varietas</option>
        @foreach($categories as $cat)
            @foreach($cat->children as $child)
                <option value="{{ $child->id }}" data-parent="{{ $cat->id }}" @selected(request('variety') == $child->id)>{{ $cat->name }} &rsaquo; {{ $child->name }}</option>
            @endforeach
        @endforeach
    </select>
    <div data-grade-wrap>
        <select name="grade" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="">Semua Kelas</option>
            @foreach($categories as $cat)
                @if ($cat->isGradedRoot())
                    @foreach($cat->children as $child)
                        @foreach($child->children as $grade)
                            <option value="{{ $grade->id }}" data-parent="{{ $child->id }}" @selected(request('grade') == $grade->id)>{{ $child->name }} &rsaquo; {{ $grade->name }}</option>
                        @endforeach
                    @endforeach
                @endif
            @endforeach
        </select>
    </div>
    <button class="bg-base border border-gray-200 px-3 py-2 rounded-md text-sm hover:border-primary">Filter</button>
    @if (request()->hasAny(['q', 'category', 'variety', 'grade']))
        <a href="{{ route('admin.diseminations.index') }}" class="px-3 py-2 rounded-md text-sm text-gray-500 hover:text-primary-dark">Reset</a>
    @endif
</form>

<form method="POST" action="{{ route('admin.diseminations.proceed') }}" id="disemination-form">
    @csrf

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-base text-gray-500 text-left">
                <tr>
                    <th class="px-4 py-3 w-12">Pilih</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Stok Tersedia</th>
                    <th class="px-4 py-3 w-48">Jumlah Diseminasi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($products as $product)
                    @php
                        $outOfStock = $product->stock <= 0;
                        $isSelected = ! $outOfStock && array_key_exists($product->id, $selected);
                    @endphp
                    <tr class="{{ $outOfStock ? 'opacity-60' : '' }}">
                        <td class="px-4 py-3">
                            <input type="checkbox" name="products[]" value="{{ $product->id }}"
                                   id="pick-{{ $product->id }}" data-pick
                                   @checked($isSelected) @disabled($outOfStock)
                                   class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary">
                        </td>
                        <td class="px-4 py-3">
                            <label for="pick-{{ $product->id }}" class="font-medium {{ $outOfStock ? '' : 'cursor-pointer' }}">{{ $product->name }}</label>
                            <span class="block text-xs text-gray-400 mt-0.5">{{ str_replace(' → ', ' › ', $product->category?->full_path ?? '-') }}</span>
                        </td>
                        <td class="px-4 py-3 {{ $outOfStock ? 'text-red-600' : '' }}">
                            {{ $product->stock }} {{ $product->packaging_unit }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($outOfStock)
                                <span class="text-xs text-gray-400">Stok habis</span>
                            @else
                                <div class="flex items-center gap-2">
                                    <input type="number" name="qty[{{ $product->id }}]"
                                           id="qty-{{ $product->id }}" data-qty
                                           min="1" max="{{ $product->stock }}"
                                           value="{{ $isSelected ? ($selected[$product->id] ?? '') : '' }}"
                                           placeholder="0" @disabled(! $isSelected)
                                           aria-label="Jumlah diseminasi {{ $product->name }}"
                                           class="w-24 rounded-md border-gray-300 px-3 py-2 border text-sm disabled:bg-base">
                                    <span class="text-xs text-gray-500">{{ $product->packaging_unit }}</span>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Produk tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 bg-white rounded-xl border border-gray-100 px-4 py-3">
        <p class="text-sm text-gray-600"><span id="selected-count">0</span> produk dipilih</p>
        <div class="flex flex-wrap items-center gap-2">
            <p id="pick-error" class="text-sm text-red-600 hidden">Pilih minimal satu produk terlebih dahulu.</p>
            <button type="submit" class="bg-primary text-white px-4 py-2 rounded-md text-sm font-semibold hover:bg-primary-dark">Lanjut Isi Data Surat &rarr;</button>
        </div>
    </div>
</form>

<script>
    (function () {
        var form = document.getElementById('disemination-form');
        if (!form) return;

        var countEl = document.getElementById('selected-count');
        var errorEl = document.getElementById('pick-error');

        function qtyFor(checkbox) {
            return form.querySelector('[data-qty][name="qty[' + checkbox.value + ']"]');
        }

        function sync() {
            var count = 0;

            Array.prototype.forEach.call(form.querySelectorAll('[data-pick]'), function (checkbox) {
                var qty = qtyFor(checkbox);
                if (!qty) return;

                qty.disabled = !checkbox.checked;

                if (checkbox.checked) {
                    count++;
                    if (qty.value === '') qty.value = 1;
                } else {
                    qty.value = '';
                }
            });

            countEl.textContent = count;

            if (count > 0) {
                errorEl.classList.add('hidden');
            }
        }

        form.addEventListener('change', function (event) {
            if (event.target.matches('[data-pick]')) sync();
        });

        form.addEventListener('submit', function (event) {
            if (form.querySelectorAll('[data-pick]:checked').length === 0) {
                event.preventDefault();
                errorEl.classList.remove('hidden');
            }
        });

        sync();
    })();
</script>

@include('admin.stock._cascade-filter')
@endsection
