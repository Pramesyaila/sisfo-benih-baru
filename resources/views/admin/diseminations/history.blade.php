@extends('layouts.admin')

@section('title', 'Riwayat Diseminasi')

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-4">
    <div>
        <h2 class="text-lg font-bold text-primary-dark">Riwayat Diseminasi</h2>
        <p class="text-sm text-gray-500 mt-1">Daftar surat diseminasi yang telah dibuat, diunggah, dan disetujui.</p>
    </div>
    <a href="{{ route('admin.diseminations.index') }}" class="bg-primary text-white font-semibold px-4 py-2 rounded-md text-sm hover:bg-primary-dark">+ Buat Diseminasi</a>
</div>

@php
    $statusOptions = [
        'menunggu_ttd' => 'Menunggu Surat TTD',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
@endphp

<form method="GET" class="mb-4 flex flex-wrap gap-2 items-end">
    <div>
        <label class="block text-xs text-gray-500 mb-1" for="q">Cari</label>
        <input type="text" id="q" name="q" value="{{ request('q') }}" placeholder="Nomor surat atau nama penerima..."
               class="rounded-md border-gray-300 px-3 py-2 border text-sm">
    </div>
    <div>
        <label class="block text-xs text-gray-500 mb-1" for="status">Status</label>
        <select name="status" id="status" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="">Semua Status</option>
            @foreach ($statusOptions as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
    <label class="block text-xs text-gray-500 mb-1" for="province">Provinsi</label>
    <select name="province" id="province" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
        <option value="">Semua Provinsi</option>
        @foreach ($provinces as $province)
            <option value="{{ $province->id }}" @selected(request('province') == $province->id)>{{ $province->name }}</option>
        @endforeach
    </select>
</div>
<div>
    <label class="block text-xs text-gray-500 mb-1" for="product">Produk</label>
    <select name="product" id="product" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
        <option value="">Semua Produk</option>
        @foreach ($products as $product)
            <option value="{{ $product->id }}" @selected(request('product') == $product->id)>{{ $product->name }}</option>
        @endforeach
    </select>
</div>
    <button class="bg-base border border-gray-200 px-3 py-2 rounded-md text-sm hover:border-primary">Cari</button>
    @if (request()->filled('q') || request()->filled('status'))
        <a href="{{ route('admin.diseminations.history') }}" class="px-3 py-2 rounded-md text-sm text-gray-500 hover:text-primary-dark">Reset</a>
    @endif
    <a href="{{ route('admin.diseminations.letters') }}" class="ml-auto bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">Surat Diseminasi</a>
</form>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-base text-gray-500 text-left">
            <tr>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Nomor Surat</th>
                <th class="px-4 py-3">Pihak Kedua</th>
                <th class="px-4 py-3">Distribusi</th>
                <th class="px-4 py-3">Jumlah Produk</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse ($diseminations as $disemination)
                <tr>
                    <td class="px-4 py-3">{{ $disemination->pickupDateLabel() }}</td>
                    <td class="px-4 py-3 font-medium">{{ $disemination->letter_number }}</td>
                    <td class="px-4 py-3">{{ $disemination->second_name ?: $disemination->kepada }}</td>
                    <td class="px-4 py-3 text-gray-500">
                        @if ($disemination->regency)
                            {{ $disemination->regency->name }}
                            <span class="block text-xs text-gray-400">{{ $disemination->province->name ?? '-' }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-500">{{ $disemination->items_count }} produk</td>
                    <td class="px-4 py-3">
                        <span class="badge {{ $disemination->statusBadgeColor() }}">{{ $disemination->statusLabel() }}</span>
                        @if ($disemination->approved_at)
                            <span class="block text-xs text-gray-400 mt-1">
                                {{ $disemination->approvedBy->name ?? '-' }} &middot; {{ $disemination->approved_at->format('d/m/Y H:i') }}
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('admin.diseminations.show', $disemination) }}" class="text-primary-dark hover:underline">Detail</a>
                            @if ($disemination->request_file_path)
                                <a href="{{ route('admin.diseminations.request.file', $disemination) }}" target="_blank" class="text-primary-dark hover:underline">Permohonan</a>
                            @endif
                            @foreach (['persetujuan' => ['Persetujuan', 'lampiran'], 'bast' => ['BAST', 'bast'], 'formulir' => ['Formulir', 'formulir']] as $key => [$label, $print])
                                @if ($disemination->{\App\Models\Disemination::SIGNED[$key]})
                                    <a href="{{ route('admin.diseminations.signed', [$disemination, 'doc' => $key]) }}" target="_blank" class="text-primary-dark font-medium hover:underline">{{ $label }} (TTD)</a>
                                
                                @endif
                            @endforeach
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">Belum ada diseminasi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $diseminations->links() }}</div>
@endsection
