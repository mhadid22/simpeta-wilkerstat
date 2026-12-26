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
{{-- Ikon tab mengikuti tema browser, bukan tombol tema aplikasi --}}
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" type="image/svg+xml" href="{{ asset('branding/atlas/light/atlas-favicon.svg') }}" media="(prefers-color-scheme: light)">
<link rel="icon" type="image/svg+xml" href="{{ asset('branding/atlas/dark/atlas-favicon-dark.svg') }}" media="(prefers-color-scheme: dark)">
<link rel="apple-touch-icon" href="{{ asset('branding/atlas/png/apple-touch-icon.png') }}">
