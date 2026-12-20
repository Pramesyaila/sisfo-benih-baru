@extends('layouts.admin')

@section('title', 'Berita Acara Kematian Ayam KUB')

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <div class="mb-5">
        <h3 class="text-lg font-bold text-primary-dark">Berita Acara Kematian</h3>
        <p class="text-xs text-gray-500 mt-1">{{ $product->name }} &middot; stok saat ini {{ $product->stock }} {{ $product->packaging_unit }}</p>
        @if ($product->category)
            <p class="text-xs text-gray-400 mt-0.5">{{ str_replace(' → ', ' › ', $product->category->full_path) }}</p>
        @endif
        <p class="text-xs text-gray-500 mt-2">Produk ini termasuk kategori Ayam KUB. Pengajuan stok keluar menggunakan Berita Acara kematian. Setelah disimpan, Anda akan diarahkan ke halaman <strong>Lapiran : Dokumentasi Berita Acara</strong> untuk mengunggah foto.</p>
    </div>

    <form method="POST" action="{{ route('admin.stock.out', $product) }}" class="space-y-5">
        @csrf
        <input type="hidden" name="reason" value="mati">

        <fieldset class="border border-gray-200 rounded-lg p-4 space-y-4">
            <legend class="px-2 text-sm font-semibold text-primary-dark">Data Berita Acara</legend>

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="letter_number">Nomor Surat</label>
                    <input type="text" id="letter_number" name="letter_number" value="{{ old('letter_number') }}"
                           placeholder="Contoh: B-663/PL.310/H.12/01/2026"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-400 mt-1">Kosongkan untuk nomor otomatis.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="letter_date">Tanggal</label>
                    <input type="date" id="letter_date" name="letter_date" value="{{ old('letter_date', now()->toDateString()) }}" required
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="first_name">Nama</label>
                    <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" required
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="first_nip">NIP</label>
                    <input type="text" id="first_nip" name="first_nip" value="{{ old('first_nip') }}" required
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="first_position">Jabatan</label>
                    <input type="text" id="first_position" name="first_position" value="{{ old('first_position') }}" required
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="qty">Jumlah ({{ $product->packaging_unit ?: 'ekor' }})</label>
                    <input type="number" id="qty" name="qty" min="1" max="{{ $product->stock }}" value="{{ old('qty') }}" required
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-400 mt-1">Stok tersedia: {{ $product->stock }} {{ $product->packaging_unit }}</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1" for="death_location">Lokasi Kematian</label>
                <input type="text" id="death_location" name="death_location" value="{{ old('death_location') }}"
                       placeholder="Contoh: Kebun IP2MP Cipaku" required
                       class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
            </div>
        </fieldset>

        <fieldset class="border border-gray-200 rounded-lg p-4 space-y-4">
            <legend class="px-2 text-sm font-semibold text-primary-dark">Keterangan Lebih Lanjut</legend>

            <div class="grid lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="death_cause">Penyebab Kematian</label>
                    <textarea id="death_cause" name="death_cause" rows="4" required
                              placeholder="Contoh: kedinginan karena cuaca"
                              class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">{{ old('death_cause') }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="death_symptoms">Gejala Sebelum Kematian</label>
                    <textarea id="death_symptoms" name="death_symptoms" rows="4" required
                              placeholder="Contoh: tidak ada gejala yang mengkhawatirkan"
                              class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">{{ old('death_symptoms') }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="death_action">Tindakan Selanjutnya</label>
                    <textarea id="death_action" name="death_action" rows="4" required
                              placeholder="Contoh: ayam yang mati telah dibakar dan dibuang sesuai prosedur kesehatan hewan"
                              class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">{{ old('death_action') }}</textarea>
                </div>
            </div>
        </fieldset>

        <fieldset class="border border-gray-200 rounded-lg p-4">
            <legend class="px-2 text-sm font-semibold text-primary-dark">Tanda Tangan</legend>
            <p class="text-xs text-gray-400">Ruang tanda tangan ini juga dicetak pada Berita Acara.</p>
            <div class="mt-4 flex justify-end">
                <div class="w-64 text-left">
                    <p class="text-sm text-gray-500">Bogor, tanggal surat</p>
                    <div class="h-20 flex items-end justify-center text-xs text-gray-300">Tanda tangan</div>
                    <p class="text-sm font-semibold border-t border-gray-300 pt-1" id="signature-name-preview">{{ old('first_name', auth()->user()->name) }}</p>
                    <p class="text-xs text-gray-500" id="signature-position-preview">{{ old('first_position', 'Jabatan') }}</p>
                </div>
            </div>
        </fieldset>

        <div class="flex flex-wrap justify-end gap-2 pt-1">
            <a href="{{ route('admin.stock.index') }}" class="px-4 py-2 rounded-md border border-gray-300 text-sm">Batal</a>
            <button class="px-4 py-2 rounded-md bg-primary text-white text-sm font-semibold hover:bg-primary-dark">Simpan &amp; Lanjut Unggah Foto</button>
        </div>
    </form>
</div>

<script>
    (function () {
        var nameInput = document.getElementById('first_name');
        var positionInput = document.getElementById('first_position');
        var namePreview = document.getElementById('signature-name-preview');
        var positionPreview = document.getElementById('signature-position-preview');

        function syncPreview() {
            if (namePreview) namePreview.textContent = nameInput.value || 'Nama Penanda Tangan';
            if (positionPreview) positionPreview.textContent = positionInput.value || 'Jabatan';
        }

        nameInput.addEventListener('input', syncPreview);
        positionInput.addEventListener('input', syncPreview);
        syncPreview();
    })();
</script>
@endsection
