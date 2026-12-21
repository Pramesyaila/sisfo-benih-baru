@extends('layouts.admin')

@section('title', 'Data Persetujuan Permohonan')

@section('content')
<div>
    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
        <div>
            <h2 class="text-lg font-bold text-primary-dark">Data Persetujuan Permohonan</h2>
            <p class="text-sm text-gray-500 mt-1">BAST dan Formulir diisi di halaman berikutnya.</p>
        </div>
        <a href="{{ $disemination ? route('admin.diseminations.show', $disemination) : route('admin.diseminations.index') }}" class="bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">Kembali</a>
    </div>

    @php
        $hasStockIssue = ! $disemination && collect($rows)->contains(fn ($row) => $row['qty'] > $row['product']->stock);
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
                            <span class="font-medium">{{ $row['product']->name }}{{ $row['group'] ? ' (' . $row['group'] . ')' : '' }}</span>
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

    <form method="POST" action="{{ $disemination ? route('admin.diseminations.update', $disemination) : route('admin.diseminations.store') }}" class="space-y-4">
        @csrf
        @if ($disemination) @method('PUT') <p class="text-sm text-red-600">Menyimpan perubahan akan menghapus surat TTD yang sudah diunggah.</p> @endif
        @if ($errors->any()) <p class="text-sm text-red-600">{{ $errors->first() }}</p> @endif

        <fieldset class="bg-white border border-gray-200 rounded-lg p-4 space-y-3">
            <legend class="px-2 text-sm font-semibold text-primary-dark">Data Surat</legend>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="letter_number">Nomor Surat</label>
                    <input type="text" id="letter_number" name="letter_number" value="{{ old('letter_number', $disemination?->letter_number) }}"
                           placeholder="Contoh: B-2608.1TP.030/H/12/2026/2026"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-400 mt-1">Kosongkan untuk nomor otomatis.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="event_date">Tanggal Surat</label>
                    <input type="date" id="event_date" name="event_date" value="{{ old('event_date', $disemination?->event_date->toDateString() ?? now()->toDateString()) }}" required
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-400 mt-1">Hari, tanggal, bulan, dan tahun pada surat mengikuti tanggal ini.</p>
                </div>
            </div>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="sifat">Sifat</label>
                    <input type="text" id="sifat" name="sifat" value="{{ old('sifat', $disemination?->sifat) }}" placeholder="Contoh: Biasa / Penting"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" for="hal">Hal</label>
                    <input type="text" id="hal" name="hal" value="{{ old('hal', $disemination?->hal ?? \App\Models\Disemination::DEFAULT_HAL) }}"
                           class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-400 mt-1">Bawaan: {{ \App\Models\Disemination::DEFAULT_HAL }}. Dapat diubah sesuai kebutuhan.</p>
                </div>
            </div>
        </fieldset>

        <fieldset class="bg-white border border-gray-200 rounded-lg p-4 space-y-3">
            <legend class="px-2 text-sm font-semibold text-primary-dark">Distribusi Diseminasi</legend>
            <p class="text-xs text-gray-400">Pilih lokasi distribusi untuk visualisasi di dashboard. Data ini tidak dicetak pada surat.</p>

            @php
                $selectedProvince = (string) old('province_id', $disemination?->province_id);
                $selectedRegency = (string) old('regency_id', $disemination?->regency_id);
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

        <fieldset class="bg-white border border-gray-200 rounded-lg p-4 grid md:grid-cols-2 gap-4 text-sm">
            <legend class="px-2 font-semibold text-primary-dark">Tujuan, Kontak, dan Penandatangan</legend>
            <label>Kepada (tampil setelah Yth.)
                <input type="text" name="kepada" value="{{ old('kepada', $disemination?->kepada ?? '') }}" required class="block w-full rounded-md border border-gray-300 px-3 py-2">
            </label>
            <label>Nomor surat permohonan (opsional)
                <input type="text" name="request_number" value="{{ old('request_number', $disemination?->request_number ?? '') }}" class="block w-full rounded-md border border-gray-300 px-3 py-2">
            </label>
            <label>Contact person
                <input type="text" name="contact_person" value="{{ old('contact_person', $disemination?->contact_person ?? \App\Models\Disemination::DEFAULT_CONTACT) }}" required class="block w-full rounded-md border border-gray-300 px-3 py-2">
            </label>
            <label>Nama penandatangan
                <input type="text" name="first_name" value="{{ old('first_name', $disemination?->first_name ?? '') }}" required class="block w-full rounded-md border border-gray-300 px-3 py-2">
            </label>
            <label>Jabatan penandatangan
                <input type="text" name="first_position" value="{{ old('first_position', $disemination?->first_position ?? '') }}" required class="block w-full rounded-md border border-gray-300 px-3 py-2">
            </label>
            <label>Alamat penandatangan
                <input type="text" name="first_address" value="{{ old('first_address', $disemination?->first_address ?? '') }}" required class="block w-full rounded-md border border-gray-300 px-3 py-2">
            </label>
            <label>NIP penandatangan (opsional)
                <input type="text" name="first_nip" value="{{ old('first_nip', $disemination?->first_nip ?? '') }}" class="block w-full rounded-md border border-gray-300 px-3 py-2">
            </label>
        </fieldset>

        <div class="flex flex-wrap justify-end gap-2 pt-1">
            <a href="{{ route('admin.diseminations.index') }}" class="px-4 py-2 rounded-md border border-gray-300 text-sm">Batal</a>
            <button class="px-4 py-2 rounded-md bg-primary text-white text-sm font-semibold hover:bg-primary-dark">Simpan Permohonan</button>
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
