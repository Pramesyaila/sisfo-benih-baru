@extends('layouts.print')

@section('title', 'Formulir Penggunaan Benih/Bibit - ' . $disemination->letter_number)

@push('styles')
<style>
    .form-table {
        width: 100%;
        max-width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }
    .form-table th,
    .form-table td {
        box-sizing: border-box;
        font-size: 12pt;
        line-height: 1.4;
        padding: 5px 7px;
        vertical-align: top;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    .form-table th {
        text-align: center;
        font-weight: 700;
        vertical-align: middle;
    }
    .form-cell {
        border: 1px solid #000;
    }
    .signature-table {
        width: 100%;
        max-width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        page-break-inside: avoid;
    }
    .signature-table td {
        border: 1px solid #000;
        box-sizing: border-box;
        font-size: 12pt;
        text-align: center;
        vertical-align: top;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
</style>
@endpush

@section('content')
@php
    $pjName = $disemination->resolvedPjName();
    $pjNip = $disemination->resolvedPjNip();
    $officerName = $disemination->resolvedOfficerName();
    $blankRows = max(0, 10 - $disemination->items->count());
@endphp

@include('partials.kop-surat', [
    'line2' => 'BADAN PERAKITAN DAN MODERNISASI PERTANIAN',
    'line3' => 'BALAI BESAR PENGEMBANGAN DAN PENERAPAN MODERNISASI PERTANIAN',
    'address' => 'JALAN TENTARA PELAJAR NO 10, BOGOR 16114 TELEPON (0251) 2000199',
    'website' => 'WEBSITE : https://penerapan.brmp.pertanian.go.id, E-Mail: brmp.penerapan@pertanian.go.id',
])

<div class="text-center" style="margin-top: 10px;">
    <p class="font-bold underline" style="margin: 0;">FORMULIR PENGGUNAAN BENIH/BIBIT</p>
</div>

<table class="form-table" style="margin-top: 14px;">
    <colgroup>
        <col style="width: 25%;">
        <col style="width: 3%;">
        <col style="width: 72%;">
    </colgroup>
    <tr>
        <td style="padding: 3px 4px;">No. Permintaan</td>
        <td style="padding: 3px 0;">:</td>
        <td style="padding: 3px 4px;">{{ $disemination->request_number ?: '............................................' }}</td>
    </tr>
    <tr>
        <td style="padding: 3px 4px;">Nama Pemohon</td>
        <td style="padding: 3px 0;">:</td>
        <td style="padding: 3px 4px;">{{ $disemination->resolvedRequesterName() ?: '............................................' }}</td>
    </tr>
    <tr>
        <td style="padding: 3px 4px;">Divisi</td>
        <td style="padding: 3px 0;">:</td>
        <td style="padding: 3px 4px;">{{ $disemination->division ?: '............................................' }}</td>
    </tr>
</table>

<table class="form-table" style="margin-top: 14px;">
    <colgroup>
        <col style="width: 8%;">
        <col style="width: 20%;">
        <col style="width: 40%;">
        <col style="width: 14%;">
        <col style="width: 18%;">
    </colgroup>
    <thead>
        <tr>
            <th class="form-cell">No.</th>
            <th class="form-cell">Tanggal Pengambilan</th>
            <th class="form-cell">Nama Barang</th>
            <th class="form-cell">Jumlah</th>
            <th class="form-cell">Satuan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($disemination->items as $item)
            <tr>
                <td class="form-cell" style="text-align: center;">{{ $loop->iteration }}</td>
                <td class="form-cell" style="text-align: center;">{{ $disemination->pickupDateLabel() }}</td>
                <td class="form-cell">{{ $item->product_name }}{{ $item->kelompok_tani ? ' (' . $item->kelompok_tani . ')' : '' }}</td>
                <td class="form-cell" style="text-align: center;">{{ number_format($item->qty, 0, ',', '.') }}</td>
                <td class="form-cell" style="text-align: center;">{{ $item->unit ?: '-' }}</td>
            </tr>
        @endforeach

        @for ($i = 0; $i < $blankRows; $i++)
            <tr>
                <td class="form-cell" style="height: 28px;">&nbsp;</td>
                <td class="form-cell">&nbsp;</td>
                <td class="form-cell">&nbsp;</td>
                <td class="form-cell">&nbsp;</td>
                <td class="form-cell">&nbsp;</td>
            </tr>
        @endfor
    </tbody>
</table>

<table class="signature-table" style="margin-top: 28px;">
    <colgroup>
        <col style="width: 33.333%;">
        <col style="width: 33.333%;">
        <col style="width: 33.334%;">
    </colgroup>
    <tr>
        <td style="padding: 7px 8px;">Disetujui oleh:</td>
        <td style="padding: 7px 8px;">Diketahui oleh:</td>
        <td style="padding: 7px 8px;">Bogor, {{ $disemination->pickupDateLabel() }}</td>
    </tr>
    <tr>
        <td style="padding: 8px 8px 10px;">
            <div style="display: flex; flex-direction: column; justify-content: space-between; min-height: 136px;">
                <p style="margin: 0;">Penanggung Jawab Kegiatan</p>
                <p class="font-bold" style="margin: 0;">{{ $pjName ?: '................................' }}</p>
            </div>
        </td>
        <td style="padding: 8px 8px 10px;">
            <div style="display: flex; flex-direction: column; justify-content: space-between; min-height: 136px;">
                <p style="margin: 0;">Manajer Gudang dan Pemasaran</p>
                <p class="font-bold" style="margin: 0;">{{ $disemination->manager_name ?: '................................' }}</p>
            </div>
        </td>
        <td style="padding: 8px 8px 10px;">
            <div style="display: flex; flex-direction: column; justify-content: space-between; min-height: 136px;">
                <p style="margin: 0;">Petugas Gudang Benih</p>
                <p class="font-bold" style="margin: 0;">{{ $officerName ?: '................................' }}</p>
            </div>
        </td>
    </tr>
    <tr>
        <td style="padding: 6px 8px;">NIP. {{ $pjNip ?: '-' }}</td>
        <td style="padding: 6px 8px;">NIP. {{ $disemination->manager_nip ?: '-' }}</td>
        <td style="padding: 6px 8px;">NIP. {{ $disemination->warehouse_officer_nip ?: '-' }}</td>
    </tr>
</table>
@endsection
