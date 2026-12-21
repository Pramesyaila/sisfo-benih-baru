@extends('layouts.admin')

@section('title', 'Detail Permohonan')

@section('content')
@php
    $doc = array_key_exists(request('doc'), \App\Models\Disemination::SIGNED) ? request('doc') : 'persetujuan';
    $tabs = ['persetujuan' => 'Persetujuan Permohonan', 'bast' => 'Berita Acara (BAST)', 'formulir' => 'Formulir (opsional)'];
    $column = \App\Models\Disemination::SIGNED[$doc];
    $signed = $disemination->$column;
    $open = $disemination->canBeCancelled() || ($doc === 'formulir' && $disemination->isDone());
    $ready = $doc !== 'bast' || filled($disemination->second_name);
    $print = ['persetujuan' => 'lampiran', 'bast' => 'bast', 'formulir' => 'formulir'][$doc];
@endphp

<div class="flex flex-wrap justify-between gap-3 mb-4">
    <div>
        <h2 class="text-lg font-bold text-primary-dark">{{ $disemination->letter_number }} <span class="badge {{ $disemination->statusBadgeColor() }}">{{ $disemination->statusLabel() }}</span></h2>
        <p class="text-sm text-gray-500">{{ $disemination->pickupDateLabel() }}, kepada {{ $disemination->kepada ?: $disemination->second_name }}</p>
        @if ($disemination->request_file_path)
            <a href="{{ route('admin.diseminations.request.file', $disemination) }}" target="_blank" class="text-sm text-primary-dark underline">Surat Permohonan</a>
        @endif
    </div>
    <a href="{{ route('admin.diseminations.letters') }}" class="self-start border border-gray-200 px-4 py-2 rounded-md text-sm">Surat Diseminasi</a>
</div>
@if ($errors->any())
    <p class="mb-3 text-sm text-red-600">{{ $errors->first() }}</p>
@endif

<nav class="flex flex-wrap gap-2 mb-4 text-sm">
    @foreach ($tabs as $key => $label)
        <a href="?doc={{ $key }}" class="px-4 py-2 rounded-md border {{ $doc === $key ? 'bg-primary text-white' : 'border-gray-200 bg-white' }}">
            {{ $label }}{{ $disemination->{\App\Models\Disemination::SIGNED[$key]} ? ' ✓' : '' }}
        </a>
    @endforeach
</nav>

<div class="bg-white rounded-xl border border-gray-100 p-4 space-y-4 text-sm">
    <h3 class="font-semibold">1. Isi data</h3>
    @if ($doc === 'persetujuan')
        <ul class="list-disc pl-5">
            @foreach ($disemination->items as $item)
                <li>{{ $item->product_name }}: {{ $item->qty }} {{ $item->unit }}{{ $item->kelompok_tani ? ' (' . $item->kelompok_tani . ')' : '' }}</li>
            @endforeach
        </ul>
        @if ($open)
            <a href="{{ route('admin.diseminations.edit', $disemination) }}" class="inline-block text-primary-dark underline">Ubah data persetujuan</a>
        @endif
    @else
        <form method="POST" action="{{ route('admin.diseminations.doc', [$disemination, $doc]) }}" class="grid md:grid-cols-2 gap-3">
            @csrf
            @foreach (\App\Models\Disemination::FORMS[$doc] as $field => $label)
                <label>{{ $label }}
                    <input type="text" name="{{ $field }}" value="{{ old($field, $disemination->$field) }}" @disabled(! $open)
                           @required($doc === 'bast' && ! str_ends_with($field, '_nip')) class="block w-full rounded-md border border-gray-300 px-3 py-2">
                </label>
            @endforeach
            @if ($open)
                <div class="md:col-span-2"><button class="bg-primary text-white px-4 py-2 rounded-md font-semibold">Simpan data</button>
                <span class="text-xs text-gray-400 ml-2">Mengubah data akan menghapus surat TTD dokumen ini.</span></div>
            @endif
        </form>
    @endif

    <h3 class="font-semibold border-t pt-4">2. Cetak</h3>
    @if ($ready)
        <a href="{{ route('admin.diseminations.print.' . $print, $disemination) }}" target="_blank" class="inline-block border border-gray-300 px-4 py-2 rounded-md">Cetak {{ $tabs[$doc] }}</a>
    @else
        <p class="text-gray-500">Simpan data BAST dulu.</p>
    @endif

    <h3 class="font-semibold border-t pt-4">3. Unggah surat yang sudah ditandatangani</h3>
    @if ($signed)
        <a href="{{ route('admin.diseminations.signed', [$disemination, 'doc' => $doc]) }}" target="_blank" class="block text-primary-dark underline">Lihat surat TTD</a>
    @endif
    @if ($open && $ready)
        <form method="POST" action="{{ route('admin.diseminations.upload', $disemination) }}" enctype="multipart/form-data" class="flex flex-wrap gap-2 items-center">
            @csrf
            <input type="hidden" name="doc" value="{{ $doc }}">
            <input type="file" name="signed_file" required accept=".pdf,.jpg,.jpeg,.png">
            <button class="bg-primary text-white px-4 py-2 rounded-md">{{ $signed ? 'Ganti' : 'Unggah' }}</button>
        </form>
    @endif
</div>
<p class="mt-3 text-sm text-gray-500">Setelah Persetujuan dan BAST ber-TTD diunggah, surat otomatis disetujui dan stok berkurang.</p>
@endsection
