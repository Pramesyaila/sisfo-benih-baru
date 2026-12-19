@extends('layouts.print')
@section('title', 'Berita Acara Serah Terima Barang - ' . $stockOut->letter_number)

@php
    $product = $stockOut->product;
    $qtyText = number_format($stockOut->qty, 0, ',', '.') . ' ' . ($product->packaging_unit ?? '');
    $date = $stockOut->letter_date;
    $isDead = $stockOut->reason === 'mati';
@endphp

@section('content')
{{-- Kop surat. Logo bisa ditambahkan dengan <img src="{{ asset('images/logo.png') }}"> di sebelah kiri. --}}
<div class="text-center border-b-4 border-double border-black pb-2">
    <p class="font-bold" style="font-size: 12pt; line-height: 1.3;">KEMENTERIAN PERTANIAN<br>
    BADAN PERAKITAN DAN MODERNISASI PERTANIAN<br>
    BALAI BESAR PENGEMBANGAN DAN PENERAPAN MODERNISASI PERTANIAN</p>
    <p style="font-size: 9pt;">JALAN TENTARA PELAJAR NO 10, BOGOR 16114 TELEPON (0251) 2000199<br>
    WEBSITE : https://penerapan.brmp.pertanian.go.id, E-Mail: brmp.penerapan@pertanian.go.id</p>
</div>

<div class="text-center mt-6">
    <p class="font-bold underline">BERITA ACARA SERAH TERIMA BARANG</p>
    <p class="font-bold">Nomor: {{ $stockOut->letter_number }}</p>
</div>

<p class="mt-5">Pada hari ini {{ $date->translatedFormat('l') }} tanggal {{ $date->translatedFormat('j') }} bulan {{ $date->translatedFormat('F') }} tahun {{ $date->translatedFormat('Y') }} yang bertandatangan di bawah ini:</p>

<table class="mt-3 w-full">
    <tr><td class="w-6 align-top">1.</td><td class="w-24 align-top">Nama</td><td class="align-top">: {{ $stockOut->first_name }}</td></tr>
    <tr><td></td><td class="align-top">Jabatan</td><td class="align-top">: {{ $stockOut->first_position }}</td></tr>
    <tr><td></td><td class="align-top">Alamat</td><td class="align-top">: {{ $stockOut->first_address }}</td></tr>
</table>
<p class="mt-2">Yang selanjutnya disebut sebagai <strong>Pihak Pertama</strong>.</p>

<table class="mt-3 w-full">
    <tr><td class="w-6 align-top">2.</td><td class="w-24 align-top">Nama</td><td class="align-top">: {{ $stockOut->second_name }}</td></tr>
    <tr><td></td><td class="align-top">Jabatan</td><td class="align-top">: {{ $stockOut->second_position }}</td></tr>
    <tr><td></td><td class="align-top">Alamat</td><td class="align-top">: {{ $stockOut->second_address }}</td></tr>
</table>
<p class="mt-2">Yang selanjutnya disebut sebagai <strong>Pihak Kedua</strong>.<br>
Dengan ini menyatakan sebagai berikut:</p>

<ol class="mt-2 list-decimal pl-6 space-y-1 text-justify">
    @if ($isDead)
        <li><strong>Pihak Pertama</strong> menyatakan bahwa {{ $product->name }}sebanyak {{ $qtyText }} dikeluarkan dari persediaan karena mati/tidak layak, dan <strong>Pihak Kedua</strong> menyatakan telah mengetahui hal tersebut.</li>
        <li>Keterangan: {{ $stockOut->purpose }}.</li>
        <li>Sejak ditandatanganinya Berita Acara ini, barang sebagaimana dimaksud pada angka 1 dihapuskan dari catatan persediaan.</li>
    @else
        <li><strong>Pihak Pertama</strong> menyerahkan kepada <strong>Pihak Kedua</strong> dan <strong>Pihak Kedua</strong> menerima dari <strong>Pihak Pertama</strong> berupa {{ $product->name }} sebanyak {{ $qtyText }}.</li>
        <li><strong>Pihak Kedua</strong> menyatakan telah menerima barang sebagaimana dimaksud pada angka 1 dari <strong>Pihak Pertama</strong> dalam jumlah yang cukup dan kondisi baik.</li>
        <li><strong>Pihak Kedua</strong> menyatakan bahwa barang sebagaimana dimaksud pada angka 1 akan digunakan sepenuhnya untuk {{ $stockOut->purpose }}.</li>
        <li>Sejak ditandatanganinya Berita Acara Serah Terima Barang ini, maka tanggung jawab penggunaan, penyimpanan, dan pengelolaan barang sepenuhnya beralih dari <strong>Pihak Pertama</strong> kepada <strong>Pihak Kedua</strong>.</li>
    @endif
</ol>

<p class="mt-3">Demikian Berita Acara Serah Terima Barang ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>

<div class="mt-6 flex justify-between" style="page-break-inside: avoid;">
    <div>
        <p class="font-bold">Pihak Kedua,</p>
        <div class="h-20"></div>
        <p>{{ $stockOut->second_name }}</p>
        @if ($stockOut->second_nip)<p>NIP. {{ $stockOut->second_nip }}</p>@endif
    </div>
    <div>
        <p class="font-bold">Pihak Pertama,</p>
        <div class="h-20"></div>
        <p>{{ $stockOut->first_name }}</p>
        @if ($stockOut->first_nip)<p>NIP. {{ $stockOut->first_nip }}</p>@endif
    </div>
</div>

<div class="mt-4 text-center" style="page-break-inside: avoid;">
    <p>Mengetahui/Menyetujui:</p>
    <p>{{ $stockOut->knows_position }}</p>
    <div class="h-20"></div>
    <p>{{ $stockOut->knows_name }}</p>
    @if ($stockOut->knows_nip)<p>NIP. {{ $stockOut->knows_nip }}</p>@endif
</div>
@endsection