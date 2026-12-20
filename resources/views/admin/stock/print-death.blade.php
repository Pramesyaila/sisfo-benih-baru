@extends('layouts.print')

@section('title', 'Berita Acara Kematian - ' . $stockOut->letter_number)

@php
    $product = $stockOut->product;
    $date = $stockOut->letter_date;
    $unit = $product->packaging_unit ?: 'ekor';
    $qtyText = number_format($stockOut->qty, 0, ',', '.') . ' ' . $unit;
@endphp

@push('styles')
<style>
    .death-page {
        line-height: 1.45;
    }

    .death-page p {
        margin: 0 0 10px;
    }

    .death-identity {
        width: 100%;
        border-collapse: collapse;
        margin: 8px 0 14px;
    }

    .death-identity td {
        vertical-align: top;
        padding: 0 0 2px;
    }

    .death-detail {
        width: 100%;
        border-collapse: collapse;
        margin: 6px 0 14px;
    }

    .death-detail td {
        vertical-align: top;
        padding: 1px 0;
    }

    .death-photo-page {
        page-break-before: always;
        break-before: page;
    }

    .death-photo-title {
        margin: 0 0 18px;
        text-align: left;
        font-weight: 700;
    }

    .death-photo-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8mm;
    }

    .death-photo-item {
        text-align: center;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .death-photo-item img {
        width: 100%;
        max-height: 110mm;
        object-fit: contain;
        border: 1px solid #d1d5db;
    }
</style>
@endpush

@section('content')
<div class="death-page">
    @include('partials.kop-surat', [
        'line2' => 'BADAN PERAKITAN DAN MODERNISASI PERTANIAN',
        'line3' => 'BALAI BESAR PENGEMBANGAN DAN PENERAPAN MODERNISASI PERTANIAN',
        'address' => 'JALAN TENTARA PELAJAR NO 10, BOGOR 16114 TELEPON (0251) 2000199',
        'website' => 'WEBSITE : https://penerapan.brmp.pertanian.go.id, E-Mail: brmp.penerapan@pertanian.go.id',
    ])

    <div style="text-align: center; margin: 20px 0 22px;">
        <p style="font-weight: 700; text-decoration: underline; margin: 0;">BERITA ACARA</p>
        <p style="font-weight: 700; margin: 0;">Nomor: {{ $stockOut->letter_number }}</p>
    </div>

    <p>Pada hari ini, {{ $stockOut->dayName() }} tanggal {{ $stockOut->dayInWords() }} bulan {{ $stockOut->monthName() }} tahun {{ $stockOut->yearInWords() }}, lokasi di {{ $stockOut->death_location }}, kami yang bertanda tangan di bawah ini:</p>

    <table class="death-identity">
        <tr>
            <td style="width: 30mm; padding-left: 8mm;">Nama</td>
            <td style="width: 4mm;">:</td>
            <td>{{ $stockOut->first_name }}</td>
        </tr>
        <tr>
            <td style="padding-left: 8mm;">NIP</td>
            <td>:</td>
            <td>{{ $stockOut->first_nip }}</td>
        </tr>
        <tr>
            <td style="padding-left: 8mm;">Jabatan</td>
            <td>:</td>
            <td>{{ $stockOut->first_position }}</td>
        </tr>
    </table>

    <p style="margin-top: 20px;">Dengan ini membuat berita acara sebagai berikut :</p>

    <p style="margin-top: 18px; text-align: justify;">Pada hari ini, tanggal {{ $date->day }} {{ $stockOut->monthName() }} {{ $date->year }}, telah mendata selama bulan {{ $stockOut->monthName() }}, jumlah {{ $product->name ?? 'ayam' }} yang mati di {{ $stockOut->death_location }} adalah sebanyak {{ $qtyText }}.</p>

    <p style="margin-top: 16px; margin-bottom: 6px;">Keterangan lebih lanjut:</p>

    <table class="death-detail">
        <tr>
            <td style="width: 7mm;">&#10003;</td>
            <td style="width: 56mm;">Penyebab kematian</td>
            <td style="width: 4mm;">:</td>
            <td>{{ $stockOut->death_cause }}</td>
        </tr>
        <tr>
            <td>&#10003;</td>
            <td>Gejala sebelum kematian</td>
            <td>:</td>
            <td>{{ $stockOut->death_symptoms }}</td>
        </tr>
        <tr>
            <td>&#10003;</td>
            <td>Tindakan selanjutnya</td>
            <td>:</td>
            <td>{{ $stockOut->death_action }}</td>
        </tr>
    </table>

    <p style="margin-top: 18px;">Demikian berita acara ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>

    <div style="margin-top: 34px; display: flex; justify-content: flex-end; page-break-inside: avoid;">
        <div style="width: 72mm; text-align: left;">
            <p style="margin: 0;">Bogor, {{ $date->day }} {{ $stockOut->monthName() }} {{ $date->year }}</p>
            <div style="height: 24mm;"></div>
            <p style="margin: 0; font-weight: 700;">{{ $stockOut->first_name }}</p>
        </div>
    </div>

    <div class="death-photo-page">
        <p class="death-photo-title">Lapiran : Dokumentasi Berita Acara</p>

        @if ($stockOut->photos->isEmpty())
            <p>Belum ada dokumentasi foto.</p>
        @else
            <div class="death-photo-grid">
                @foreach ($stockOut->photos as $photo)
                    <div class="death-photo-item">
                        <img src="{{ route('admin.stock.outs.photo', $photo) }}" alt="Dokumentasi Berita Acara {{ $loop->iteration }}">
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
