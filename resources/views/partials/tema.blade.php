{{-- Dijalankan sebelum CSS dimuat supaya mode gelap tidak didahului kilatan terang. Dipakai layout dan login.
     Pilihan disimpan per browser: "terang", "gelap", atau tidak ada (ikuti sistem). --}}
<script>
    window.terapkanTema = function () {
        var pilihan = null;
        try { pilihan = localStorage.getItem('tema'); } catch (e) {}
        var gelap = pilihan === 'gelap' || (pilihan !== 'terang' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', gelap);
        return { pilihan: pilihan === 'gelap' || pilihan === 'terang' ? pilihan : 'sistem', gelap: gelap };
    };
    window.terapkanTema();
</script>
{{-- Ikon tab mengikuti tema browser, bukan tombol tema aplikasi. Browser menyimpan favicon jauh lebih lama
     daripada halaman, jadi URL-nya diberi versi supaya diambil ulang saat berkasnya berubah. --}}
@php($ikonTab = fn (string $berkas) => asset($berkas).'?v='.filemtime(public_path($berkas)))
<link rel="icon" href="{{ $ikonTab('favicon.ico') }}" sizes="32x32">
@foreach ([16, 32, 48, 192] as $px)
<link rel="icon" type="image/png" href="{{ $ikonTab("branding/atlas/png/favicon-{$px}.png") }}" sizes="{{ $px }}x{{ $px }}">
@endforeach
<link rel="icon" type="image/svg+xml" href="{{ $ikonTab('branding/atlas/light/atlas-favicon.svg') }}" media="(prefers-color-scheme: light)">
<link rel="icon" type="image/svg+xml" href="{{ $ikonTab('branding/atlas/dark/atlas-favicon-dark.svg') }}" media="(prefers-color-scheme: dark)">
<link rel="apple-touch-icon" href="{{ $ikonTab('branding/atlas/png/apple-touch-icon.png') }}">
