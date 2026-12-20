<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Cetak Dokumen')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
    @page {
        size: A4;
        margin:0;
    }

    body {
        font-family: Calibri, 'Carlito', 'Segoe UI', Arial, sans-serif;
        font-size: 12pt;
        background: #e5e7eb;
        margin: 0;
        padding: 0;
    }

    .print-page {
        width: 210mm;
        max-width: 210mm;
        margin: 30px auto;
        background: #fff;
        padding: 20mm;
        box-sizing: border-box;
        box-shadow: 0 0 10px rgba(0,0,0,.15);
        font-size: 12pt;
        line-height: 1;
    }

    @media print {

        html,
        body {
            background: #fff;
            margin: 0;
            padding: 0;
            font-size: 12pt;
        }

        .no-print {
            display: none !important;
        }

        .print-page {
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 10mm;
            box-shadow: none;
            line-height: 1;
        }
    }
</style>
    @stack('styles')
</head>
<body>
    <div class="no-print fixed top-4 right-4 z-10">
        <button onclick="window.print()" class="bg-green-700 text-white px-4 py-2 rounded-md shadow-lg hover:brightness-95 text-sm font-semibold">🖨️ Cetak / Simpan sebagai PDF</button>
        <a href="javascript:history.back()" class="ml-2 bg-white border px-4 py-2 rounded-md shadow-lg hover:bg-gray-50 text-sm">← Kembali</a>
    </div>

    <div class="print-page">
        @yield('content')
    </div>
</body>
</html>