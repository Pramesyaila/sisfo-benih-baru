@extends('layouts.print')

@section('title', 'Persetujuan Permohonan Benih Padi - ' . $disemination->letter_number)

@push('styles')
<style>
    .lampiran-meta {
        width: 100%;
        max-width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        line-height: 1.6;
    }
    .lampiran-meta td {
        box-sizing: border-box;
        font-size: 12pt;
        padding: 2px 0;
        vertical-align: top;
    }
    .lampiran-table {
        width: 100%;
        max-width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }
    .lampiran-table th,
    .lampiran-table td {
        border: 1px solid #000;
        box-sizing: border-box;
        font-size: 12pt;
        line-height: 1.35;
        padding: 6px 8px;
        vertical-align: middle;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    .lampiran-table th {
        text-align: center;
        font-weight: 700;
    }
</style>
@endpush

@section('content')
@include('partials.kop-surat', [
    'line2' => 'BADAN PERAKITAN DAN MODERNISASI PERTANIAN',
    'line3' => 'BALAI BESAR PENGEMBANGAN DAN PENERAPAN MODERNISASI PERTANIAN',
    'address' => 'JALAN TENTARA PELAJAR NO 10, BOGOR 16114 TELEPON (0251) 2000199',
    'website' => 'WEBSITE : https://penerapan.brmp.pertanian.go.id, E-Mail: brmp.penerapan@pertanian.go.id',
])

<table class="lampiran-meta">
    <colgroup>
        <col style="width: 17%;">
        <col style="width: 3%;">
        <col style="width: 42%;">
        <col style="width: 38%;">
    </colgroup>
    <tr>
        <td>Nomor</td>
        <td>:</td>
        <td>{{ $disemination->letter_number }}</td>
        <td style="text-align: right; white-space: nowrap;">{{ $disemination->pickupDateLabel() }}</td>
    </tr>
    <tr>
        <td>Sifat</td>
        <td>:</td>
        <td colspan="2">{{ $disemination->sifat ?: '-' }}</td>
    </tr>
    <tr>
        <td>Lampiran</td>
        <td>:</td>
        <td colspan="2">1 (satu) berkas</td>
    </tr>
    <tr>
        <td>Hal</td>
        <td>:</td>
        <td colspan="2">{{ $disemination->resolvedHal() }}</td>
    </tr>
</table>

<div style="margin-top: 22px; line-height: 1.5;">
    <p style="margin: 0;">Yth.</p>
    <p style="margin: 0;">{{ $disemination->kepada ?: $disemination->second_position }}</p>
    <p style="margin: 0;">di</p>
    <p style="margin: 0;">Tempat</p>
</div>

<p style="margin: 18px 0 0; text-align: justify; line-height: 1.6;">
    Sehubungan dengan surat permohonan benih padi yang telah Saudara sampaikan kepada kami dengan nomor
    {{ $disemination->request_number ?: '............................................' }}
    tanggal {{ $disemination->pickupDateLabel() }} perihal Permohonan Benih Padi, maka dengan ini kami menyetujui
    permohonan tersebut. Adapun rincian yang disetujui adalah sebagai berikut:
</p>

<table class="lampiran-table" style="margin-top: 12px;">
    <colgroup>
        <col style="width: 7%;">
        <col style="width: 22%;">
        <col style="width: 41%;">
        <col style="width: 15%;">
        <col style="width: 15%;">
    </colgroup>
    <thead>
        <tr>
            <th>No.</th>
            <th>Komoditas</th>
            <th>Varietas dan Kelas Benih/Galur</th>
            <th>Jumlah</th>
            <th>Satuan</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($disemination->items->sortBy('kelompok_tani')->values() as $item)
            @if ($item->kelompok_tani && ($loop->first || $disemination->items->sortBy('kelompok_tani')->values()[$loop->index - 1]->kelompok_tani !== $item->kelompok_tani))
                <tr><td colspan="5"><strong>Kelompok Tani: {{ $item->kelompok_tani }}</strong></td></tr>
            @endif
            @php
                $product = $item->product;
                $category = $product?->category;
                $rootName = $category?->root()?->name;

                $komoditas = match ($rootName) {
                    'Padi' => 'Benih Padi',
                    'Hortikultura' => 'Benih ' . ($category?->variety_name ?? $category?->name ?? 'Hortikultura'),
                    'Ayam KUB' => $category?->variety_name ?? $category?->name ?? 'Ayam KUB',
                    default => $category?->name ?? 'Benih',
                };

                $varietas = $item->product_name;
                if ($category?->grade_name) {
                    $varietas .= ' kelas ' . $category->grade_name;
                }
            @endphp
            <tr>
                <td style="text-align: center;">{{ $loop->iteration }}</td>
                <td>{{ $komoditas }}</td>
                <td>{{ $varietas }}</td>
                <td style="text-align: center;">{{ number_format($item->qty, 0, ',', '.') }}</td>
                <td style="text-align: center;">{{ $item->unit ?: '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" style="text-align: center;">Tidak ada produk.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<p style="margin: 14px 0 0; text-align: justify; line-height: 1.6;">
    Untuk informasi lebih lanjut terkait layanan benih dan bibit dapat menghubungi {{ $disemination->contact_person ?: \App\Models\Disemination::DEFAULT_CONTACT }}. Demikian surat
    persetujuan ini disampaikan untuk dapat dipergunakan sebagaimana mestinya.
</p>

<p style="margin: 12px 0 0; line-height: 1.6;">
    Atas perhatian dan kerja sama yang baik, kami ucapkan terima kasih.
</p>

<div style="margin-top: 22px; page-break-inside: avoid;">
    <div style="width: 78mm; margin-left: auto; text-align: center; line-height: 1.45;">
        <p style="margin: 0;">Ditandatangani oleh</p>
        <p style="margin: 0;">{{ $disemination->first_position }},</p>
        <div style="height: 78px;"></div>
        <p class="font-bold underline" style="margin: 0;">{{ $disemination->first_name }}</p>
        @if ($disemination->first_nip)
            <p style="margin: 0;">NIP. {{ $disemination->first_nip }}</p>
        @endif
    </div>
</div>
@endsection
