@extends('layouts.admin')

@section('title', 'Pengajuan Stok Keluar')

@section('content')
<form method="GET" class="mb-4 flex flex-wrap gap-2 items-end">
    <select name="status" class="rounded-md border-gray-300 px-3 py-2 border text-sm">
        <option value="">Semua Status</option>
        <option value="menunggu_ttd" @selected(request('status') === 'menunggu_ttd')>Menunggu Surat TTD</option>
        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
        <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
    </select>
    <button class="bg-base border border-gray-200 px-3 py-2 rounded-md text-sm hover:border-primary">Filter</button>
    <a href="{{ route('admin.stock.index') }}" class="ml-auto bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">&larr; Stok Masuk / Keluar</a>
</form>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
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
                    @else
                        -
                    @endif
                </td>
                <td class="px-4 py-3"><span class="badge {{ $o->statusBadgeColor() }}">{{ $o->statusLabel() }}</span></td>
                <td class="px-4 py-3">
                    @if ($o->isWaiting())
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.stock.outs.print', $o) }}" target="_blank" class="text-primary-dark hover:underline">Cetak Surat</a>

                            <form method="POST" action="{{ route('admin.stock.outs.upload', $o) }}" enctype="multipart/form-data" class="flex items-center gap-2"
                                  data-confirm-title="Unggah surat TTD?"
                                  data-confirm-message="Stok akan langsung berkurang setelah surat diunggah."
                                  data-confirm-button="Unggah">
                                @csrf
                                <input type="file" name="signed_file" required accept=".pdf,.jpg,.jpeg,.png" class="text-xs">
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
                        </div>
                    @elseif ($o->transaction?->attachment_path)
                        <a href="{{ route('admin.stock.attachment', $o->transaction) }}" target="_blank" class="text-primary-dark hover:underline">Lihat Surat TTD</a>
                    @else
                        <span class="text-gray-400">-</span>
                    @endif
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