@php
    $kopBlue = '#2E75B6';
    $kopLogoExists = is_file(public_path('images/kop-logo.png'));
    $kopLine2 = $line2 ?? 'BADAN PERAKITAN DAN MODERNISASI PERTANIAN';
    $kopLine3 = $line3 ?? 'BALAI BESAR PENGEMBANGAN DAN PENERAPAN MODERNISASI PERTANIAN';
    $kopAddress = $address ?? 'JALAN TENTARA PELAJAR NO 10, BOGOR 16114 TELEPON (0251) 2000199';
    $kopWebsite = $website ?? 'WEBSITE : https://penerapan.brmp.pertanian.go.id, E-Mail: brmp.penerapan@pertanian.go.id';
@endphp
<div class="kop-surat" style="border-bottom: 3px double {{ $kopBlue }}; padding-bottom: 6px; margin-bottom: 16px;">
    <table style="width: 100%; border-collapse: collapse; table-layout: fixed;">
        <tr>
            @if ($kopLogoExists)
                <td style="width: 24mm; padding: 0 3mm 0 0; text-align: center; vertical-align: middle;">
                    <img src="{{ asset('images/kop-logo.png') }}" alt="Logo Kementerian Pertanian" style="width: 20mm; max-height: 22mm; object-fit: contain;">
                </td>
            @endif
            <td style="vertical-align: middle; text-align: center; color: {{ $kopBlue }}; line-height: 1.3;">
                <p style="margin: 0; font-weight: 700;">KEMENTERIAN PERTANIAN</p>
                <p style="margin: 0; font-weight: 700;">{{ $kopLine2 }}</p>
                <p style="margin: 0; font-weight: 700;">{{ $kopLine3 }}</p>
                <p style="margin: 3px 0 0;">{{ $kopAddress }}</p>
                <p style="margin: 0;">{{ $kopWebsite }}</p>
            </td>
        </tr>
    </table>
</div>
