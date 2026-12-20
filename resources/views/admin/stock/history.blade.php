@extends('layouts.admin')

@section('title', 'Riwayat Stok')

@section('content')
<form method="GET" id="stock-filter" class="mb-4 flex flex-wrap gap-2 items-end bg-white p-4 rounded-xl border border-gray-100">
    <div>
        <label class="block text-xs text-gray-500 mb-1">Kategori</label>
        <select name="category" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="">Semua</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" data-graded="{{ $cat->isGradedRoot() ? '1' : '0' }}" @selected(request('category') == $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs text-gray-500 mb-1">Varietas</label>
        <select name="variety" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="">Semua</option>
            @foreach($categories as $cat)
                @foreach($cat->children as $child)
                    <option value="{{ $child->id }}" data-parent="{{ $cat->id }}" @selected(request('variety') == $child->id)>{{ $cat->name }} &rsaquo; {{ $child->name }}</option>
                @endforeach
            @endforeach
        </select>
    </div>
    <div data-grade-wrap>
        <label class="block text-xs text-gray-500 mb-1">Kelas</label>
        <select name="grade" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="">Semua</option>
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
    <div>
        <label class="block text-xs text-gray-500 mb-1">Produk</label>
        <select name="product_id" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="">Semua</option>
            @foreach($products as $p)
                <option value="{{ $p->id }}" @selected(request('product_id') == $p->id)>{{ $p->name }}@if ($p->category) ({{ str_replace(' → ', ' › ', $p->category->full_path) }})@endif</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs text-gray-500 mb-1">Jenis</label>
        <select name="type" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="">Semua</option>
            <option value="masuk" @selected(request('type')==='masuk')>Masuk</option>
            <option value="keluar" @selected(request('type')==='keluar')>Keluar</option>
        </select>
    </div>
    <div>
    <label class="block text-xs text-gray-500 mb-1">Alasan</label>
    <select name="reason" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
        <option value="">Semua</option>
        <option value="terjual" @selected(request('reason')==='terjual')>Terjual</option>
        <option value="diseminasi" @selected(request('reason')==='diseminasi')>Diseminasi</option>
        <option value="mati" @selected(request('reason')==='mati')>Produk Mati</option>
    </select>
</div>
<div>
    <label class="block text-xs text-gray-500 mb-1">Provinsi</label>
    <select name="province_id" id="province-filter" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
        <option value="">Semua</option>
        @foreach($provinces as $province)
            <option value="{{ $province->id }}" @selected(request('province_id') == $province->id)>{{ $province->name }}</option>
        @endforeach
    </select>
</div>
<div>
    <label class="block text-xs text-gray-500 mb-1">Kabupaten/Kota</label>
    <select name="regency_id" id="regency-filter" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
        <option value="">Semua</option>
        @foreach($provinces as $province)
            @foreach($province->regencies as $regency)
                <option value="{{ $regency->id }}" data-province="{{ $province->id }}" @selected(request('regency_id') == $regency->id)>{{ $regency->name }}</option>
            @endforeach
        @endforeach
    </select>
</div>
    <div>
        <label class="block text-xs text-gray-500 mb-1">Dari</label>
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
    </div>
    <div>
        <label class="block text-xs text-gray-500 mb-1">Sampai</label>
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
    </div>
    <button class="bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">Filter</button>
</form>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-base text-gray-500 text-left">
            <tr>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Produk</th>
                <th class="px-4 py-3">Kategori</th>
                <th class="px-4 py-3">Jenis</th>
                <th class="px-4 py-3">Jumlah</th>
                <th class="px-4 py-3">Stok Sebelum &rarr; Sesudah</th>
                <th class="px-4 py-3">Berita Acara</th>
                <th class="px-4 py-3">Tujuan</th>
                <th class="px-4 py-3">Petugas</th>
                <th class="px-4 py-3">Lampiran / Bukti</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse($transactions as $t)
            <tr>
                <td class="px-4 py-3">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 font-medium">{{ $t->product->name ?? '-' }}</td>
                <td class="px-4 py-3 text-gray-500">
                    {{ str_replace(' → ', ' › ', $t->product?->category?->full_path ?? '-') }}
                </td>
                <td class="px-4 py-3">
                    <span class="badge {{ $t->type === 'masuk' ? 'bg-primary text-white' : 'bg-accent text-primary-dark' }}">{{ ucfirst($t->type) }}</span>
                    @if ($t->reason)
    <span class="block text-xs text-gray-500 mt-1">{{ $t->reason === 'mati' ? 'Produk Mati' : 'Diseminasi' }}</span>
@elseif ($t->type === 'keluar' && $t->order_id)
    <span class="block text-xs text-gray-500 mt-1">Terjual</span>
@endif   
                </td>
                <td class="px-4 py-3">{{ $t->qty }}</td>
                <td class="px-4 py-3 text-gray-500">{{ $t->stock_before }} &rarr; {{ $t->stock_after }}</td>
                <td class="px-4 py-3 text-gray-500">{{ $t->note ?: '-' }}</td>
                <td class="px-4 py-3 text-gray-500">
    @if ($t->stockOut?->regency)
        {{ $t->stockOut->regency->name }}, {{ $t->stockOut->regency->province->name }}
        @if ($t->stockOut->second_name)<span class="block text-xs text-gray-400">{{ $t->stockOut->second_name }}</span>@endif
    @elseif ($t->disemination)
        Diseminasi &middot; {{ $t->disemination->second_name }}
        <span class="block text-xs text-gray-400">{{ $t->disemination->letter_number }}</span>
    @elseif ($t->order)
        {{ $t->order->user->name ?? '-' }}
        <span class="block text-xs text-gray-400">{{ collect([$t->order->user->domisili ?? null, $t->order->user->provinsi ?? null])->filter()->implode(', ') ?: '-' }}</span>
    @else
        -
    @endif
</td>
                <td class="px-4 py-3">{{ $t->user->name ?? '-' }}</td>
                <td class="px-4 py-3">
                    @if ($url = $t->attachmentUrl())
    <a href="{{ $url }}" target="_blank" class="text-primary-dark hover:underline">Lihat</a>
@elseif ($t->order_id)
    <span class="text-xs text-gray-400">Menunggu faktur</span>
@elseif ($t->disemination)
    <a href="{{ route('admin.diseminations.print.bast', $t->disemination) }}" target="_blank" class="text-primary-dark hover:underline">Berita Acara</a>
@else
    <span class="text-gray-400">-</span>
@endif
                </td>
            </tr>
            @empty
            <tr><td colspan="10" class="px-4 py-8 text-center text-gray-400">Tidak ada riwayat pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $transactions->links() }}</div>
<script>
    (function () {
        var prov = document.getElementById('province-filter');
        var reg = document.getElementById('regency-filter');
        if (!prov || !reg) return;

        function apply() {
            Array.prototype.forEach.call(reg.options, function (opt) {
                if (opt.value === '') return;
                var show = !prov.value || opt.dataset.province === prov.value;
                opt.hidden = !show;
                opt.disabled = !show;
                if (!show && opt.selected) reg.value = '';
            });
        }

        prov.addEventListener('change', apply);
        apply();
    })();
</script>
@include('admin.stock._cascade-filter')
@endsection