@extends('layouts.admin')

@section('title', 'Pengajuan Stok Keluar')

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <div class="mb-5">
        <h3 class="text-lg font-bold text-primary-dark">Pengajuan Stok Keluar</h3>
        <p class="text-xs text-gray-500 mt-1">{{ $product->name }} &middot; stok saat ini {{ $product->stock }} {{ $product->packaging_unit }}</p>
        @if ($product->category)
            <p class="text-xs text-gray-400 mt-0.5">{{ str_replace(' → ', ' › ', $product->category->full_path) }}</p>
        @endif
        <p class="text-xs text-gray-500 mt-2">Setelah disimpan, surat dapat dicetak. Stok baru berkurang setelah surat yang sudah ditandatangani diunggah dan disetujui di halaman Pengajuan Keluar.</p>
    </div>

    <form method="POST" action="{{ route('admin.stock.out', $product) }}" class="space-y-4">
        @csrf

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Alasan Keluar</label>
                <select name="reason" id="reason-select" required class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <option value="">Pilih alasan</option>
                    <option value="diseminasi" @selected(old('reason') === 'diseminasi')>Diseminasi</option>
                    @if ($canDeclareDead)
                        <option value="mati" @selected(old('reason') === 'mati')>Produk Mati</option>
                    @endif
                </select>
                @unless ($canDeclareDead)
                    <p class="text-xs text-gray-400 mt-1">Opsi Produk Mati hanya untuk produk kategori ayam.</p>
                @endunless
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Jumlah</label>
                <input type="number" name="qty" min="1" max="{{ $product->stock }}" value="{{ old('qty') }}" required class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
            </div>
        </div>

        <div id="region-fields" class="space-y-4" style="display:none">
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Provinsi</label>
                    <select id="province-select" class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                        <option value="">Pilih Provinsi</option>
                        @foreach ($provinces as $province)
                            <option value="{{ $province->id }}">{{ $province->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Kabupaten/Kota</label>
                    <select name="regency_id" id="regency-select" class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                        <option value="">Pilih Kabupaten/Kota</option>
                        @foreach ($provinces as $province)
                            @foreach ($province->regencies as $regency)
                                <option value="{{ $regency->id }}" data-province="{{ $province->id }}" @selected(old('regency_id') == $regency->id)>{{ $regency->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>
            
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Tujuan / Keterangan</label>
            <textarea name="purpose" rows="3" required class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">{{ old('purpose') }}</textarea>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium mb-1">Nomor Surat</label>
        <input type="text" name="letter_number" value="{{ old('letter_number') }}" placeholder="Contoh: B-1308/TP.030/H.12/03/2026" class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
        <p class="text-xs text-gray-400 mt-1">Kosongkan untuk nomor otomatis.</p>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Tanggal Surat</label>
        <input type="date" name="letter_date" value="{{ old('letter_date', now()->toDateString()) }}" required class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
    </div>
</div>

@php
    $parties = [
        'first' => ['title' => 'Pihak Pertama (Penyerah)', 'address' => true],
        'second' => ['title' => 'Pihak Kedua (Penerima)', 'address' => true],
        'knows' => ['title' => 'Mengetahui / Menyetujui', 'address' => false],
    ];
@endphp

@foreach ($parties as $key => $party)
    <fieldset class="border border-gray-200 rounded-lg p-4 space-y-3">
        <legend class="px-2 text-sm font-semibold text-primary-dark">{{ $party['title'] }}</legend>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Nama</label>
                <input type="text" name="{{ $key }}_name" value="{{ old($key . '_name') }}" required class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">NIP</label>
                <input type="text" name="{{ $key }}_nip" value="{{ old($key . '_nip') }}" class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Jabatan</label>
            <input type="text" name="{{ $key }}_position" value="{{ old($key . '_position') }}" required class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
        </div>
        @if ($party['address'])
            <div>
                <label class="block text-sm font-medium mb-1">Alamat</label>
                <textarea name="{{ $key }}_address" rows="2" required class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">{{ old($key . '_address') }}</textarea>
            </div>
        @endif
    </fieldset>
@endforeach

        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('admin.stock.index') }}" class="px-4 py-2 rounded-md border border-gray-300 text-sm">Batal</a>
            <button class="px-4 py-2 rounded-md bg-primary text-white text-sm font-semibold hover:bg-primary-dark">Simpan &amp; Siapkan Surat</button>
        </div>
    </form>
</div>

<script>
    (function () {
        var reason = document.getElementById('reason-select');
        var wrap = document.getElementById('region-fields');
        var prov = document.getElementById('province-select');
        var reg = document.getElementById('regency-select');

        function applyReason() {
            var show = reason.value === 'diseminasi';
            wrap.style.display = show ? '' : 'none';
            Array.prototype.forEach.call(wrap.querySelectorAll('input,select'), function (el) { el.disabled = !show; });
        }

        function applyProvince() {
            Array.prototype.forEach.call(reg.options, function (opt) {
                if (opt.value === '') return;
                var show = opt.dataset.province === prov.value;
                opt.hidden = !show;
                opt.disabled = !show;
                if (!show && opt.selected) reg.value = '';
            });
            reg.disabled = !prov.value || reason.value !== 'diseminasi';
        }

        var selected = reg.options[reg.selectedIndex];
        if (selected && selected.dataset.province) prov.value = selected.dataset.province;

        reason.addEventListener('change', function () { applyReason(); applyProvince(); });
        prov.addEventListener('change', applyProvince);
        applyReason();
        applyProvince();
    })();
</script>
@endsection