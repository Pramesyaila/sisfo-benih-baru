@php
    $reportDate = now()->translatedFormat('d F Y');
    $periodText = \Carbon\Carbon::parse($from)->translatedFormat('d M Y') . ' s.d. '
        . \Carbon\Carbon::parse($to)->translatedFormat('d M Y');
    $printedBy = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok Masuk &amp; Keluar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: Calibri, 'Carlito', 'Segoe UI', Arial, sans-serif;
            font-size: 12pt;
            color: #000;
        }
        .report-page { max-width: 100%; padding: 1.5cm; background: #fff; font-size: 12pt; }

        .report-header {
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .report-title { font-size: 12pt; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .report-subtitle { font-size: 12pt; margin-top: 2px; }

        .report-meta { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; font-size: 12pt; }
        .report-meta dt { font-weight: 700; }
        .report-meta dd { margin: 0 0 2px; }

        .report-summary { width: 100%; border-collapse: collapse; margin: 12px 0 18px; font-size: 12pt; }
        .report-summary th, .report-summary td { border: 1px solid #000; padding: 6px 10px; }
        .report-summary th { background: #F1F5F9; text-align: left; }
        .report-summary td.value { text-align: right; font-weight: 700; }

        .report-table { width: 100%; border-collapse: collapse; font-size: 12pt; }
        .report-table thead th {
            border: 1px solid #000;
            background: #F1F5F9;
            padding: 7px 6px;
            text-align: left;
            font-size: 12pt;
            text-transform: uppercase;
            letter-spacing: .03em;
        }
        .report-table tbody td { border: 1px solid #000; padding: 6px; vertical-align: top; }
        .report-table tbody tr:nth-child(even) td { background: #FAFAFA; }
        .report-table .num { text-align: right; white-space: nowrap; }
        .report-table tfoot td { border: 1px solid #000; padding: 7px 6px; font-weight: 700; background: #F8FAFC; }

        .report-signature { margin-top: 28px; display: flex; justify-content: flex-end; }
        .report-signature__box { width: 260px; text-align: center; font-size: 12pt; }

        @page { size: A4 landscape; margin: 1cm; }

        @media print {
            .no-print { display: none !important; }
            body { margin: 0; background: #fff; }
            .report-page { box-shadow: none !important; margin: 0 !important; max-width: none !important; padding: 0 !important; }
            .report-table { page-break-inside: auto; }
            .report-table tr { page-break-inside: avoid; page-break-after: auto; }
            .report-table thead { display: table-header-group; }
            .report-signature { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="no-print fixed top-4 right-4 z-10 flex gap-2">
    <button onclick="window.print()" class="bg-green-700 text-white px-4 py-2 rounded-md shadow-lg hover:brightness-95 text-sm font-semibold">Cetak Laporan</button>
    <a href="javascript:history.back()" class="bg-white border px-4 py-2 rounded-md shadow-lg hover:bg-gray-50 text-sm">Kembali</a>
</div>

<div class="report-page mx-auto my-8 shadow-lg">
    <div class="report-header flex items-start justify-between gap-6">
        <div>
            <p class="report-title">Laporan Stok Masuk &amp; Keluar</p>
            <p class="report-subtitle">Sistem Informasi Pengelolaan dan Penjualan Benih/Bibit</p>
        </div>
        <div class="text-right">
            <p class="report-subtitle">Tanggal cetak: {{ $reportDate }}</p>
            <p class="report-subtitle">Dicetak oleh: {{ $printedBy?->name ?? '-' }}</p>
        </div>
    </div>

    <dl class="report-meta">
        <div>
            <dt>Periode laporan</dt>
            <dd>{{ $periodText }}</dd>
            @if (! empty($categoryLabel))
                <dt>Kategori</dt>
                <dd>{{ $categoryLabel }}</dd>
            @endif
            @if (! empty($varietyLabel))
                <dt>Varietas</dt>
                <dd>{{ $varietyLabel }}</dd>
            @endif
        </div>
        <div class="text-right">
            <dt>Jumlah data</dt>
            <dd>{{ $transactions->count() }} transaksi</dd>
        </div>
    </dl>

    <table class="report-summary">
        <thead>
            <tr>
                <th colspan="2">Ringkasan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total stok masuk</td>
                <td class="value">{{ number_format($totalMasuk, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Total stok keluar</td>
                <td class="value">{{ number_format($totalKeluar, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 10%">Tanggal</th>
                <th style="width: 24%">Produk</th>
                <th style="width: 22%">Kategori</th>
                <th style="width: 8%">Jenis</th>
                <th style="width: 8%" class="num">Jumlah</th>
                <th style="width: 9%" class="num">Stok Akhir</th>
                <th style="width: 19%">Berita Acara</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $t)
                <tr>
                    <td>{{ $t->created_at->format('d/m/Y') }}</td>
                    <td>{{ $t->product->name ?? '-' }}</td>
                    <td>
                        {{ optional(optional($t->product)->category?->parent)->name }}
                        @if (optional($t->product)->category?->parent)
                            &rsaquo;
                        @endif
                        {{ optional(optional($t->product)->category)->name }}
                    </td>
                    <td>{{ ucfirst($t->type) }}</td>
                    <td class="num">{{ $t->qty }}</td>
                    <td class="num">{{ $t->stock_after }}</td>
                    <td>{{ $t->note ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding: 18px;">Tidak ada data pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="report-signature">
        <div class="report-signature__box">
            <p>{{ $printedBy?->locationLabel() ?? 'Bogor' }}, {{ now()->format('d F Y') }}</p>
            <p style="font-weight:700">Kepala Unit</p>
            <div style="height: 70px"></div>
            <p style="border-top:1px solid #000; padding-top:4px">(............................)</p>
        </div>
    </div>
</div>
</body>
</html>
