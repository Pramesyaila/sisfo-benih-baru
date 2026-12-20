@extends('layouts.admin')

@section('title', 'Detail Diseminasi')

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-4">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="text-lg font-bold text-primary-dark">Diseminasi {{ $disemination->letter_number }}</h2>
            <span class="badge {{ $disemination->statusBadgeColor() }}">{{ $disemination->statusLabel() }}</span>
        </div>
        <p class="text-sm text-gray-500 mt-1">
            Tanggal surat: {{ $disemination->pickupDateLabel() }}
            &middot; Dibuat oleh {{ $disemination->creator->name ?? '-' }}
        </p>
        @if ($disemination->regency)
            <p class="text-sm text-gray-500 mt-1">
                Distribusi: {{ $disemination->regency->name }}{{ $disemination->province ? ', ' . $disemination->province->name : '' }}
            </p>
        @endif
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.diseminations.history') }}" class="bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">Riwayat</a>
        <a href="{{ route('admin.diseminations.print.lampiran', $disemination) }}" target="_blank" class="bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">Cetak Lampiran</a>
        <a href="{{ route('admin.diseminations.print.bast', $disemination) }}" target="_blank" class="bg-accent text-primary-dark px-4 py-2 rounded-md text-sm font-semibold hover:brightness-95">Cetak Berita Acara</a>
        <a href="{{ route('admin.diseminations.print.formulir', $disemination) }}" target="_blank" class="bg-primary text-white px-4 py-2 rounded-md text-sm font-semibold hover:bg-primary-dark">Cetak Formulir Penggunaan</a>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="text-sm">
        @if ($disemination->isWaitingSigned())
            <p class="text-gray-600">Surat sudah dibuat dan stok belum dikurangi. Cetak surat, mintakan tanda tangan, lalu unggah salinannya di menu Surat Diseminasi.</p>
        @elseif ($disemination->isAwaitingApproval())
            <p class="text-gray-600">Surat TTD sudah diunggah dan menunggu persetujuan. Stok belum dikurangi sampai surat disetujui di menu Surat Diseminasi.</p>
        @elseif ($disemination->isDone())
            <p class="text-gray-600">
                Surat disetujui dan stok produk sudah dikurangi.
                @if ($disemination->approved_at)
                    <span class="text-gray-400">Disetujui {{ $disemination->approved_at->format('d/m/Y H:i') }} oleh {{ $disemination->approvedBy->name ?? '-' }}.</span>
                @endif
            </p>
        @elseif ($disemination->isCancelled())
            <p class="text-gray-600">Surat dibatalkan dan stok tidak berubah.</p>
        @endif

        @if ($disemination->signed_file_path)
            <a href="{{ route('admin.diseminations.signed', $disemination) }}" target="_blank" class="inline-block text-primary-dark hover:underline mt-1">Lihat Surat TTD yang diunggah</a>
        @endif
    </div>

    @if ($disemination->canBeCancelled())
        <a href="{{ route('admin.diseminations.letters') }}" class="bg-primary text-white px-4 py-2 rounded-md text-sm font-semibold hover:bg-primary-dark">
            Buka Surat Diseminasi &rarr;
        </a>
    @endif
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto mb-4">
    <table class="w-full text-sm">
        <thead class="bg-base text-gray-500 text-left">
            <tr>
                <th class="px-4 py-3">No.</th>
                <th class="px-4 py-3">Nama Barang</th>
                <th class="px-4 py-3">Jumlah</th>
                <th class="px-4 py-3">Satuan</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse ($disemination->items as $item)
                <tr>
                    <td class="px-4 py-3">{{ $loop->iteration }}</td>
                    <td class="px-4 py-3 font-medium">{{ $item->product_name }}</td>
                    <td class="px-4 py-3">{{ number_format($item->qty, 0, ',', '.') }}</td>
                    <td class="px-4 py-3">{{ $item->unit ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Tidak ada produk.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="grid md:grid-cols-2 gap-4">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h3 class="font-semibold text-primary-dark mb-3">Berita Acara Serah Terima Barang</h3>
        <dl class="text-sm space-y-4 leading-relaxed">
            <div class="space-y-1">
                <dt class="text-xs text-gray-400 uppercase tracking-wide">Pihak Pertama</dt>
                <dd class="font-medium">{{ $disemination->first_name }}</dd>
                <dd class="text-gray-500">{{ $disemination->first_position }}</dd>
                <dd class="text-gray-500">{{ $disemination->first_address }}</dd>
                @if ($disemination->first_nip)
                    <dd class="text-gray-500">NIP. {{ $disemination->first_nip }}</dd>
                @endif
            </div>
            <div class="space-y-1">
                <dt class="text-xs text-gray-400 uppercase tracking-wide">Pihak Kedua</dt>
                <dd class="font-medium">{{ $disemination->second_name }}</dd>
                <dd class="text-gray-500">{{ $disemination->second_position }}</dd>
                <dd class="text-gray-500">{{ $disemination->second_address }}</dd>
                @if ($disemination->second_nip)
                    <dd class="text-gray-500">NIP. {{ $disemination->second_nip }}</dd>
                @endif
            </div>
            <div class="space-y-1">
                <dt class="text-xs text-gray-400 uppercase tracking-wide">Mengetahui / Menyetujui</dt>
                <dd class="font-medium">{{ $disemination->knows_name }}</dd>
                <dd class="text-gray-500">{{ $disemination->knows_position }}</dd>
                @if ($disemination->knows_nip)
                    <dd class="text-gray-500">NIP. {{ $disemination->knows_nip }}</dd>
                @endif
            </div>
        </dl>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h3 class="font-semibold text-primary-dark mb-3">Formulir Penggunaan Benih/Bibit</h3>
        <dl class="text-sm space-y-4 leading-relaxed">
            <div class="grid grid-cols-[9rem_1fr] gap-x-3 gap-y-1">
                <dt class="text-gray-500">No. Permintaan</dt>
                <dd>{{ $disemination->request_number ?: '-' }}</dd>
            </div>
            <div class="grid grid-cols-[9rem_1fr] gap-x-3 gap-y-1">
                <dt class="text-gray-500">Nama Pemohon</dt>
                <dd>{{ $disemination->resolvedRequesterName() ?: '-' }}</dd>
            </div>
            <div class="grid grid-cols-[9rem_1fr] gap-x-3 gap-y-1">
                <dt class="text-gray-500">Divisi</dt>
                <dd>{{ $disemination->division ?: '-' }}</dd>
            </div>
            <div class="space-y-1">
                <dt class="text-xs text-gray-400 uppercase tracking-wide">Penanggung Jawab Kegiatan</dt>
                <dd class="font-medium">{{ $disemination->resolvedPjName() ?: '-' }}</dd>
                @if ($disemination->resolvedPjNip())
                    <dd class="text-gray-500">NIP. {{ $disemination->resolvedPjNip() }}</dd>
                @endif
            </div>
            <div class="space-y-1">
                <dt class="text-xs text-gray-400 uppercase tracking-wide">Manajer Gudang dan Pemasaran</dt>
                <dd class="font-medium">{{ $disemination->manager_name ?: '-' }}</dd>
                @if ($disemination->manager_nip)
                    <dd class="text-gray-500">NIP. {{ $disemination->manager_nip }}</dd>
                @endif
            </div>
            <div class="space-y-1">
                <dt class="text-xs text-gray-400 uppercase tracking-wide">Petugas Gudang Benih</dt>
                <dd class="font-medium">{{ $disemination->resolvedOfficerName() ?: '-' }}</dd>
                @if ($disemination->warehouse_officer_nip)
                    <dd class="text-gray-500">NIP. {{ $disemination->warehouse_officer_nip }}</dd>
                @endif
            </div>
        </dl>
    </div>
</div>
@endsection
