@extends('layouts.admin')

@section('title', 'Pengajuan Stok Keluar')

@section('content')
<div class="mb-4">
    <h2 class="text-lg font-bold text-primary-dark">Pengajuan Stok Keluar</h2>
    <p class="text-sm text-gray-500 mt-1">
        Pengajuan per produk (diseminasi manual atau produk mati). Stok berkurang setelah surat TTD disetujui.
    </p>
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
        <a href="{{ route('admin.stock.outs.index') }}" class="px-3 py-2 rounded-md text-sm text-gray-500 hover:text-primary-dark">Reset</a>
    @endif
    <a href="{{ route('admin.stock.index') }}" class="ml-auto bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">&larr; Stok Masuk / Keluar</a>
</form>

{{-- Pengajuan stok keluar per produk. --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
    <div class="px-4 py-3 border-b border-gray-100">
        <h3 class="font-semibold text-primary-dark">Pengajuan Stok Keluar</h3>
        <p class="text-xs text-gray-500 mt-0.5">
            Pengajuan per produk (diseminasi manual atau produk mati). Stok berkurang setelah surat TTD disetujui.
        </p>
    </div>
    <table class="w-full text-sm">
        <thead class="bg-base text-gray-500 text-left">
            <tr>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">No. Surat</th>
                <th class="px-4 py-3">Produk</th>
                <th class="px-4 py-3">Alasan</th>
                <th class="px-4 py-3">Jumlah</th>
                <th class="px-4 py-3">Tujuan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Aksi / Bukti</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse($stockOuts as $o)
                <tr>
                    <td class="px-4 py-3">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $o->letter_number }}</td>
                    <td class="px-4 py-3 font-medium">{{ $o->product->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $o->reasonLabel() }}</td>
                    <td class="px-4 py-3">{{ $o->qty }}</td>
                    <td class="px-4 py-3 text-gray-500">
                        @if ($o->regency)
                            {{ $o->regency->name }}, {{ $o->regency->province->name }}
                        @elseif ($o->isDeath() && $o->death_location)
                            {{ $o->death_location }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="badge {{ $o->statusBadgeColor() }}">{{ $o->statusLabel() }}</span>
                        @if ($o->approved_at)
                            <span class="block text-xs text-gray-400 mt-1">
                                {{ $o->approvedBy->name ?? '-' }} &middot; {{ $o->approved_at->format('d/m/Y H:i') }}
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.stock.outs.print', $o) }}" target="_blank" class="text-primary-dark hover:underline">
                                {{ $o->isDeath() ? 'Cetak Berita Acara' : 'Cetak Surat' }}
                            </a>

                            @if ($o->isDeath())
                                <a href="{{ route('admin.stock.outs.photos', $o) }}" class="text-primary-dark hover:underline">
                                    Lampiran Foto{{ $o->photos->count() ? ' (' . $o->photos->count() . ')' : '' }}
                                </a>
                            @endif

                            @if ($o->isWaiting())
                                <form method="POST" action="{{ route('admin.stock.outs.upload', $o) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2"
                                      data-confirm-title="Unggah surat TTD?"
                                      data-confirm-message="Stok belum berkurang. Pengajuan akan menunggu persetujuan sebelum stok dikurangi."
                                      data-confirm-button="Unggah">
                                    @csrf
                                    <input type="file" name="signed_file" required accept=".pdf,.jpg,.jpeg,.png" class="text-xs w-40" aria-label="File surat TTD {{ $o->letter_number }}">
                                    <button class="bg-primary text-white px-3 py-1.5 rounded-md text-xs hover:bg-primary-dark">Unggah</button>
                                </form>

                                <form method="POST" action="{{ route('admin.stock.outs.cancel', $o) }}"
                                      data-confirm-title="Batalkan pengajuan?"
                                      data-confirm-message="Pengajuan dibatalkan dan stok tidak berubah."
                                      data-confirm-button="Batalkan"
                                      data-confirm-tone="danger">
                                    @csrf
                                    <button class="text-red-600 hover:underline text-xs">Batalkan</button>
                                </form>
                            @elseif ($o->isAwaitingApproval())
                                @if ($o->signed_file_path)
                                    <a href="{{ route('admin.stock.outs.signed', $o) }}" target="_blank" class="text-primary-dark hover:underline">Lihat Surat TTD</a>
                                @endif

                                <form method="POST" action="{{ route('admin.stock.outs.approve', $o) }}"
                                      data-confirm-title="Setujui pengajuan keluar?"
                                      data-confirm-message="Stok produk akan dikurangi sekarang."
                                      data-confirm-button="Setujui">
                                    @csrf
                                    <button class="bg-primary text-white px-3 py-1.5 rounded-md text-xs font-semibold hover:bg-primary-dark">Setujui</button>
                                </form>

                                <form method="POST" action="{{ route('admin.stock.outs.cancel', $o) }}"
                                      data-confirm-title="Batalkan pengajuan?"
                                      data-confirm-message="Pengajuan dibatalkan dan stok tidak berubah."
                                      data-confirm-button="Batalkan"
                                      data-confirm-tone="danger">
                                    @csrf
                                    <button class="text-red-600 hover:underline text-xs">Batalkan</button>
                                </form>
                            @elseif ($o->signed_file_path)
                                <a href="{{ route('admin.stock.outs.signed', $o) }}" target="_blank" class="text-primary-dark hover:underline">Lihat Surat TTD</a>
                            @elseif ($o->transaction?->attachment_path)
                                <a href="{{ route('admin.stock.attachment', $o->transaction) }}" target="_blank" class="text-primary-dark hover:underline">Lihat Surat TTD</a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">Belum ada pengajuan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $stockOuts->links() }}</div>
@endsection
