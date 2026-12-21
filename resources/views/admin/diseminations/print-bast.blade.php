@extends('layouts.print')

@section('title', 'Berita Acara Serah Terima Barang - ' . $disemination->letter_number)

@php
    $itemTexts = $disemination->items
        ->map(fn ($item) => $item->product_name . ' sebanyak ' . number_format($item->qty, 0, ',', '.') . ' ' . $item->unit . ($item->kelompok_tani ? ' untuk Kelompok Tani ' . $item->kelompok_tani : ''))
        ->values();

    if ($itemTexts->count() > 1) {
        $lastItem = $itemTexts->pop();
        $itemsText = $itemTexts->implode(', ') . ', dan ' . $lastItem;
    } else {
        $itemsText = $itemTexts->first() ?? '-';
    }
@endphp

@section('content')
@include('partials.kop-surat', [
    'line2' => 'BADAN PERAKITAN DAN MODERNISASI PERTANIAN',
    'line3' => 'BALAI BESAR PENGEMBANGAN DAN PENERAPAN MODERNISASI PERTANIAN',
    'address' => 'JALAN TENTARA PELAJAR NO 10, BOGOR 16114 TELEPON (0251) 2000199',
    'website' => 'WEBSITE : https://penerapan.brmp.pertanian.go.id, E-Mail: brmp.penerapan@pertanian.go.id',
])

<div class="text-center mt-4">
    <p class="font-bold underline">BERITA ACARA SERAH TERIMA BARANG</p>
    <p class="font-bold">Nomor: {{ $disemination->letter_number }}</p>
</div>

<div style="line-height: 1.5;">
    <p class="mt-3 text-justify">Pada hari ini {{ $disemination->dayName() }} tanggal {{ $disemination->dayInWords() }} bulan {{ $disemination->monthName() }} tahun {{ $disemination->yearInWords() }} yang bertandatangan di bawah ini:</p>

    <table class="mt-2 w-full">
        <tr>
            <td class="w-6 align-top">1.</td>
            <td class="w-24 align-top">Nama</td>
            <td class="w-3 align-top">:</td>
            <td class="align-top">{{ $disemination->first_name }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="align-top">Jabatan</td>
            <td class="align-top">:</td>
            <td class="align-top">{{ $disemination->first_position }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="align-top">Alamat</td>
            <td class="align-top">:</td>
            <td class="align-top">{{ $disemination->first_address }}</td>
        </tr>
    </table>
    <p class="mt-1">Yang selanjutnya disebut sebagai <strong>Pihak Pertama</strong>.</p>

    <table class="mt-2 w-full">
        <tr>
            <td class="w-6 align-top">2.</td>
            <td class="w-24 align-top">Nama</td>
            <td class="w-3 align-top">:</td>
            <td class="align-top">{{ $disemination->second_name }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="align-top">Jabatan</td>
            <td class="align-top">:</td>
            <td class="align-top">{{ $disemination->second_position }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="align-top">Alamat</td>
            <td class="align-top">:</td>
            <td class="align-top">{{ $disemination->second_address }}</td>
        </tr>
    </table>
    <p class="mt-1">Yang selanjutnya disebut sebagai <strong>Pihak Kedua</strong>.</p>

    <p class="mt-2">Dengan ini menyatakan sebagai berikut:</p>
    <ol class="mt-2 list-decimal pl-6 space-y-1 text-justify">
        <li><strong>Pihak Pertama</strong> menyerahkan kepada <strong>Pihak Kedua</strong> dan <strong>Pihak Kedua</strong> menerima dari <strong>Pihak Pertama</strong> berupa {{ $itemsText }}.</li>
        <li><strong>Pihak Kedua</strong> menyatakan telah menerima benih sebagaimana dimaksud pada angka 1 dari <strong>Pihak Pertama</strong> dalam jumlah yang cukup dan kondisi baik.</li>
        <li>Sejak ditandatanganinya Berita Acara Serah Terima Barang ini, maka tanggung jawab penggunaan, penyimpanan, dan pengelolaan barang sepenuhnya beralih dari <strong>Pihak Pertama</strong> kepada <strong>Pihak Kedua</strong>.</li>
    </ol>

    <p class="mt-2 text-justify">Demikian Berita Acara Serah Terima Barang ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>

    <table class="mt-5 w-full" style="page-break-inside: avoid;">
        <tr>
            <td class="w-1/2 text-center align-top">
                <p>Pihak Kedua</p>
                <div style="height: 48px;"></div>
                <p class="font-bold">{{ $disemination->second_name }}</p>
                @if ($disemination->second_nip)
                    <p>NIP. {{ $disemination->second_nip }}</p>
                @endif
            </td>
            <td class="w-1/2 text-center align-top">
                <p>Pihak Pertama</p>
                <div style="height: 48px;"></div>
                <p class="font-bold">{{ $disemination->first_name }}</p>
                @if ($disemination->first_nip)
                    <p>NIP. {{ $disemination->first_nip }}</p>
                @endif
            </td>
        </tr>
    </table>

    <div class="mt-3 text-center" style="page-break-inside: avoid;">
        <p>Mengetahui/Menyetujui:</p>
        <p>{{ $disemination->knows_position }}</p>
        <div style="height: 48px;"></div>
        <p class="font-bold">{{ $disemination->knows_name }}</p>
        @if ($disemination->knows_nip)
            <p>NIP. {{ $disemination->knows_nip }}</p>
        @endif
    </div>
</div>
@endsection
