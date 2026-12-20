@extends('layouts.admin')

@section('title', 'Data Surat Diseminasi')

@section('content')
<div>
    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
        <div>
            <h2 class="text-lg font-bold text-primary-dark">Data Surat Diseminasi</h2>
            <p class="text-sm text-gray-500 mt-1">Lengkapi data surat. Setelah disimpan, Berita Acara Serah Terima Barang, Formulir Penggunaan Benih/Bibit, dan Lampiran Persetujuan Permohonan Benih Padi dapat dicetak. Stok belum berkurang sampai surat TTD diunggah dan disetujui di menu Surat Diseminasi.</p>
        </div>
        <a href="{{ route('admin.diseminations.index') }}" class="bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">&larr; Ubah Pilihan Produk</a>
    </div>

    @php
        $hasStockIssue = collect($rows)->contains(fn ($row) => $row['qty'] > $row['product']->stock);
    @endphp

    @if ($hasStockIssue)
        <div class="mb-4">
            <x-admin.alert type="error" message="Ada jumlah produk yang melebihi stok saat ini. Kembali ke pilihan produk untuk menyesuaikan jumlah."></x-admin.alert>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto mb-4">
        <table class="w-full text-sm">
            <thead class="bg-base text-gray-500 text-left">
                <tr>
                    <th class="px-4 py-3">No.</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Jumlah</th>
                    <th class="px-4 py-3">Stok Saat Ini</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($rows as $row)
                    <tr>
                        <td class="px-4 py-3">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3">
                            <span class="font-medium">{{ $row['product']->name }}</span>
                            <span class="block text-xs text-gray-400 mt-0.5">{{ str_replace(' → ', ' › ', $row['product']->category?->full_path ?? '-') }}</span>
                        </td>
                        <td class="px-4 py-3 {{ $row['qty'] > $row['product']->stock ? 'text-red-600 font-semibold' : '' }}">
                            {{ $row['qty'] }} {{ $row['product']->packaging_unit }}
                        </td>
                        <td class="px-4 py-3">{{ $row['product']->stock }} {{ $row['product']->packaging_unit }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <form method="POST" action="{{ route('admin.diseminations.store') }}" class="space-y-4">
        @csrf

        <fieldset class="bg-white border border-gray-200 rounded-lg p-4 space-y-3">
            <legend class="px-2 text-sm font-semibold text-primary-dark">Data Surat</legend>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="letter_number">Nomor Surat</label>
                    <input type="text" id="letter_number" name="letter_number" value="{{ old('letter_number') }}"
                           placeholder="Contoh: B-2608.1TP.030/H/12/2026/2026"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-400 mt-1">Kosongkan untuk nomor otomatis.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="event_date">Tanggal Surat</label>
                    <input type="date" id="event_date" name="event_date" value="{{ old('event_date', now()->toDateString()) }}" required
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-400 mt-1">Hari, tanggal, bulan, dan tahun pada surat mengikuti tanggal ini.</p>
                </div>
            </div>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="sifat">Sifat</label>
                    <input type="text" id="sifat" name="sifat" value="{{ old('sifat') }}" placeholder="Contoh: Biasa / Penting"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="hal">Hal</label>
                    <input type="text" id="hal" name="hal" value="{{ old('hal', \App\Models\Disemination::DEFAULT_HAL) }}"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-400 mt-1">Bawaan: {{ \App\Models\Disemination::DEFAULT_HAL }}. Dapat diubah sesuai kebutuhan.</p>
                </div>
            </div>
        </fieldset>

        <fieldset class="bg-white border border-gray-200 rounded-lg p-4 space-y-3">
            <legend class="px-2 text-sm font-semibold text-primary-dark">Distribusi Diseminasi</legend>
            <p class="text-xs text-gray-400">Pilih lokasi distribusi untuk visualisasi di dashboard. Data ini tidak dicetak pada surat.</p>

            @php
                $selectedProvince = (string) old('province_id', '');
                $selectedRegency = (string) old('regency_id', '');
            @endphp

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="province_id">Provinsi</label>
                    <select id="province_id" name="province_id" required
                            class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                        <option value="">Pilih Provinsi</option>
                        @foreach ($provinces as $province)
                            <option value="{{ $province->id }}" @selected($selectedProvince === (string) $province->id)>{{ $province->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="regency_id">Kabupaten/Kota</label>
                    <select id="regency_id" name="regency_id" required
                            class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                        <option value="">Pilih Kabupaten/Kota</option>
                        @foreach ($provinces as $province)
                            @foreach ($province->regencies as $regency)
                                <option value="{{ $regency->id }}" data-province="{{ $province->id }}" @selected($selectedRegency === (string) $regency->id)>{{ $regency->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>
        </fieldset>

        @php
            $parties = [
                'first' => ['title' => 'Pihak Pertama (Penyerah)', 'address' => true],
                'second' => ['title' => 'Pihak Kedua (Penerima)', 'address' => true],
                'knows' => ['title' => 'Mengetahui / Menyetujui (Berita Acara)', 'address' => false],
            ];
        @endphp

        @foreach ($parties as $key => $party)
            <fieldset class="bg-white border border-gray-200 rounded-lg p-4 space-y-3">
                <legend class="px-2 text-sm font-semibold text-primary-dark">{{ $party['title'] }}</legend>
                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1" for="{{ $key }}_name">Nama</label>
                        <input type="text" id="{{ $key }}_name" name="{{ $key }}_name" value="{{ old($key . '_name') }}" required
                               class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="{{ $key }}_nip">NIP</label>
                        <input type="text" id="{{ $key }}_nip" name="{{ $key }}_nip" value="{{ old($key . '_nip') }}" placeholder="Opsional"
                               class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="{{ $key }}_position">Jabatan</label>
                    <input type="text" id="{{ $key }}_position" name="{{ $key }}_position" value="{{ old($key . '_position') }}" required
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                @if ($party['address'])
                    <div>
                        <label class="block text-sm font-medium mb-1" for="{{ $key }}_address">Alamat</label>
                        <textarea id="{{ $key }}_address" name="{{ $key }}_address" rows="2" required
                                  class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">{{ old($key . '_address') }}</textarea>
                    </div>
                @endif
            </fieldset>
        @endforeach

        <fieldset class="bg-white border border-gray-200 rounded-lg p-4 space-y-3">
            <legend class="px-2 text-sm font-semibold text-primary-dark">Formulir Penggunaan Benih/Bibit (Lampiran)</legend>

            <div class="grid md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="request_number">No. Permintaan</label>
                    <input type="text" id="request_number" name="request_number" value="{{ old('request_number') }}" placeholder="Opsional"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="requester_name">Nama Pemohon</label>
                    <input type="text" id="requester_name" name="requester_name" value="{{ old('requester_name') }}" placeholder="Kosongkan bila sama dengan Pihak Kedua"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="division">Divisi</label>
                    <input type="text" id="division" name="division" value="{{ old('division') }}" placeholder="Opsional"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
            </div>

            <p class="text-xs text-gray-400">Pengesahan formulir (opsional). Bila dikosongkan, nama Penanggung Jawab Kegiatan mengikuti Pihak Pertama dan Petugas Gudang Benih mengikuti akun petugas yang login.</p>

            <div class="grid md:grid-cols-3 gap-4">
                <div class="space-y-2">
                    <p class="text-sm font-medium">Penanggung Jawab Kegiatan</p>
                    <input type="text" name="pj_name" value="{{ old('pj_name') }}" placeholder="Nama" aria-label="Nama Penanggung Jawab Kegiatan"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <input type="text" name="pj_nip" value="{{ old('pj_nip') }}" placeholder="NIP (opsional)" aria-label="NIP Penanggung Jawab Kegiatan"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                <div class="space-y-2">
                    <p class="text-sm font-medium">Manajer Gudang dan Pemasaran</p>
                    <input type="text" name="manager_name" value="{{ old('manager_name') }}" placeholder="Nama" aria-label="Nama Manajer Gudang dan Pemasaran"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <input type="text" name="manager_nip" value="{{ old('manager_nip') }}" placeholder="NIP (opsional)" aria-label="NIP Manajer Gudang dan Pemasaran"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                <div class="space-y-2">
                    <p class="text-sm font-medium">Petugas Gudang Benih</p>
                    <input type="text" name="warehouse_officer_name" value="{{ old('warehouse_officer_name', auth()->user()->name) }}" placeholder="Nama" aria-label="Nama Petugas Gudang Benih"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <input type="text" name="warehouse_officer_nip" value="{{ old('warehouse_officer_nip') }}" placeholder="NIP (opsional)" aria-label="NIP Petugas Gudang Benih"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
            </div>
        </fieldset>

        <div class="flex flex-wrap justify-end gap-2 pt-1">
            <a href="{{ route('admin.diseminations.index') }}" class="px-4 py-2 rounded-md border border-gray-300 text-sm">Batal</a>
            <button class="px-4 py-2 rounded-md bg-primary text-white text-sm font-semibold hover:bg-primary-dark">Simpan &amp; Siapkan Surat</button>
        </div>
    </form>
</div>

<script>
    (function () {
        var province = document.getElementById('province_id');
        var regency = document.getElementById('regency_id');
        if (!province || !regency) return;

        function applyProvince() {
            Array.prototype.forEach.call(regency.options, function (option) {
                if (option.value === '') return;
                var show = option.dataset.province === province.value;
                option.hidden = !show;
                option.disabled = !show;
                if (!show && option.selected) regency.value = '';
            });
        }

        province.addEventListener('change', function () {
            regency.value = '';
            applyProvince();
        });

        applyProvince();
    })();
</script>
@endsection
