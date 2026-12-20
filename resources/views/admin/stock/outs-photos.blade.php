@extends('layouts.admin')

@section('title', 'Lapiran : Dokumentasi Berita Acara')

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-4">
    <div>
        <h2 class="text-lg font-bold text-primary-dark text-left">Lapiran : Dokumentasi Berita Acara</h2>
        <p class="text-sm text-gray-500 mt-1">
            {{ $stockOut->product->name ?? '-' }} &middot; {{ $stockOut->letter_number }}
            &middot; {{ $stockOut->qty }} {{ $stockOut->product->packaging_unit ?? 'ekor' }}
        </p>
        <p class="text-xs text-gray-400 mt-1">Lokasi kematian: {{ $stockOut->death_location ?: '-' }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.stock.outs.index') }}" class="bg-base border border-gray-200 px-4 py-2 rounded-md text-sm hover:border-primary">&larr; Pengajuan Keluar</a>
        <a href="{{ route('admin.stock.outs.print', $stockOut) }}" target="_blank" class="bg-accent text-primary-dark px-4 py-2 rounded-md text-sm font-semibold hover:brightness-95">Cetak Berita Acara</a>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
    @if ($stockOut->isCancelled())
        <p class="text-sm text-red-600">Pengajuan ini sudah dibatalkan sehingga foto dokumentasi tidak dapat diubah.</p>
    @else
        <form method="POST" action="{{ route('admin.stock.outs.photos.upload', $stockOut) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium mb-1" for="photos">Pilih Foto Dokumentasi</label>
                <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required
                       class="w-full rounded-md border-gray-300 px-3 py-2 border text-sm bg-white">
                <p class="text-xs text-gray-400 mt-1">Foto dapat dipilih beberapa sekaligus. Format JPG, PNG, atau WEBP. Maksimal 5 MB per foto.</p>
            </div>
            <button class="px-4 py-2 rounded-md bg-primary text-white text-sm font-semibold hover:bg-primary-dark">Unggah Foto</button>
        </form>
    @endif
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <h3 class="font-semibold text-primary-dark mb-4">Dokumentasi Foto ({{ $stockOut->photos->count() }})</h3>

    @if ($stockOut->photos->isEmpty())
        <p class="text-sm text-gray-400">Belum ada foto dokumentasi.</p>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach ($stockOut->photos as $photo)
                <div class="border border-gray-200 rounded-lg overflow-hidden bg-base">
                    <img src="{{ route('admin.stock.outs.photo', $photo) }}" alt="Dokumentasi {{ $loop->iteration }}"
                         class="w-full h-44 object-cover">
                    <div class="p-3 flex items-center justify-between gap-2">
                        <span class="text-xs text-gray-500 truncate" title="{{ $photo->original_name }}">{{ $photo->original_name ?: 'Foto ' . $loop->iteration }}</span>
                        @unless ($stockOut->isCancelled())
                            <form method="POST" action="{{ route('admin.stock.outs.photos.destroy', $photo) }}"
                                  data-confirm-title="Hapus foto dokumentasi?"
                                  data-confirm-message="Foto akan dihapus dari lampiran Berita Acara."
                                  data-confirm-button="Hapus"
                                  data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs text-red-600 hover:underline">Hapus</button>
                            </form>
                        @endunless
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
