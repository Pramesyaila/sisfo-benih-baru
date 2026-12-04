@php
    $landingLogo = \App\Models\LandingContent::current()->logoUrl();
@endphp

@if ($landingLogo)
    {{-- Logo instansi (sama dengan katalog), selebar area sidebar. --}}
    <span class="flex items-center justify-center w-full h-11 bg-white rounded-md px-3">
        <img src="{{ $landingLogo }}" alt="Logo instansi" class="max-h-9 max-w-full w-auto object-contain">
    </span>
@else
    {{-- Cadangan bila belum ada logo yang diunggah. --}}
    <span class="bg-accent text-primary-dark rounded-full w-9 h-9 flex items-center justify-center">🌾</span>
    SI Benih &amp; Bibit
@endif