@extends('layouts.admin')

@section('title', 'Surat Diseminasi')

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-4">
    <div>
        <h2 class="text-lg font-bold text-primary-dark">Surat Diseminasi</h2>
        <p class="text-sm text-gray-500 mt-1">
            Cetak surat, mintakan tanda tangan, lalu unggah salinannya. Stok produk berkurang setelah surat disetujui.
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.diseminations.history') }}" class="bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">Riwayat Diseminasi</a>
        <a href="{{ route('admin.diseminations.index') }}" class="bg-primary text-white px-4 py-2 rounded-md text-sm font-semibold hover:bg-primary-dark">+ Buat Diseminasi</a>
    </div>
</div>

@php
    $statusOptions = [
        'menunggu_ttd' => 'Menunggu Surat TTD',
        'menunggu_persetujuan' => 'Menunggu Persetujuan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
@endphp

<form method="GET" class="mb-4 flex flex-wrap gap-2 items-end">
    <div>
        <label class="block text-xs text-gray-500 mb-1" for="status-filter">Status</label>
        <select name="status" id="status-filter" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
            <option value="">Semua Status</option>
            @foreach ($statusOptions as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <button class="bg-base border border-gray-200 px-3 py-2 rounded-md text-sm hover:border-primary">Filter</button>
    @if (request()->filled('status'))
        <a href="{{ route('admin.diseminations.letters') }}" class="px-3 py-2 rounded-md text-sm text-gray-500 hover:text-primary-dark">Reset</a>
    @endif
</form>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-base text-gray-500 text-left">
            <tr>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">No. Surat</th>
                <th class="px-4 py-3">Penerima</th>
                <th class="px-4 py-3">Produk</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Aksi / Bukti</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse($diseminations as $d)
                <tr>
                    <td class="px-4 py-3">{{ $d->pickupDateLabel() }}</td>
                    <td class="px-4 py-3">
                        <span class="font-medium">{{ $d->letter_number }}</span>
                        <a href="{{ route('admin.diseminations.show', $d) }}" class="block text-xs text-primary-dark hover:underline mt-0.5">Detail</a>
                    </td>
                    <td class="px-4 py-3">
                        {{ $d->second_name }}
                        @if ($d->regency)
                            <span class="block text-xs text-gray-400">{{ $d->regency->name }}, {{ $d->province->name ?? '-' }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-500">{{ $d->items_count }} produk</td>
                    <td class="px-4 py-3">
                        <span class="badge {{ $d->statusBadgeColor() }}">{{ $d->statusLabel() }}</span>
                        @if ($d->approved_at)
                            <span class="block text-xs text-gray-400 mt-1">
                                {{ $d->approvedBy->name ?? '-' }} &middot; {{ $d->approved_at->format('d/m/Y H:i') }}
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.diseminations.print.bast', $d) }}" target="_blank" class="text-primary-dark hover:underline">Berita Acara</a>
                            <a href="{{ route('admin.diseminations.print.formulir', $d) }}" target="_blank" class="text-primary-dark hover:underline">Formulir</a>

                            @if ($d->isWaitingSigned())
                                <form method="POST" action="{{ route('admin.diseminations.upload', $d) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2"
                                      data-confirm-title="Unggah surat TTD?"
                                      data-confirm-message="Stok belum berkurang. Surat akan menunggu persetujuan sebelum stok dikurangi."
                                      data-confirm-button="Unggah">
                                    @csrf
                                    <input type="file" name="signed_file" required accept=".pdf,.jpg,.jpeg,.png" class="text-xs w-40" aria-label="File surat TTD {{ $d->letter_number }}">
                                    <button class="bg-primary text-white px-3 py-1.5 rounded-md text-xs hover:bg-primary-dark">Unggah</button>
                                </form>

                                <form method="POST" action="{{ route('admin.diseminations.cancel', $d) }}"
                                      data-confirm-title="Batalkan surat diseminasi?"
                                      data-confirm-message="Surat dibatalkan dan stok tidak berubah."
                                      data-confirm-button="Batalkan"
                                      data-confirm-tone="danger">
                                    @csrf
                                    <button class="text-red-600 hover:underline text-xs">Batalkan</button>
                                </form>
                            @elseif ($d->isAwaitingApproval())
                                @if ($d->signed_file_path)
                                    <a href="{{ route('admin.diseminations.signed', $d) }}" target="_blank" class="text-primary-dark hover:underline">Lihat Surat TTD</a>
                                @endif

                                <form method="POST" action="{{ route('admin.diseminations.approve', $d) }}"
                                      data-confirm-title="Setujui surat diseminasi?"
                                      data-confirm-message="Stok seluruh produk pada surat ini akan dikurangi sekarang."
                                      data-confirm-button="Setujui">
                                    @csrf
                                    <button class="bg-primary text-white px-3 py-1.5 rounded-md text-xs font-semibold hover:bg-primary-dark">Setujui</button>
                                </form>

                                <form method="POST" action="{{ route('admin.diseminations.cancel', $d) }}"
                                      data-confirm-title="Batalkan surat diseminasi?"
                                      data-confirm-message="Surat dibatalkan dan stok tidak berubah."
                                      data-confirm-button="Batalkan"
                                      data-confirm-tone="danger">
                                    @csrf
                                    <button class="text-red-600 hover:underline text-xs">Batalkan</button>
                                </form>
                            @elseif ($d->signed_file_path)
                                <a href="{{ route('admin.diseminations.signed', $d) }}" target="_blank" class="text-primary-dark hover:underline">Lihat Surat TTD</a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada surat diseminasi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $diseminations->links() }}</div>
@endsection
