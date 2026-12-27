<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - Login</title>
    @include('partials.tema')
    @vite(['resources/css/app.css', 'resources/js/login.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-latar text-teks">

    <div class="fixed top-4 right-4"><x-tema /></div>

    <div class="bg-permukaan rounded-2xl shadow-xl w-full max-w-md px-5 py-8 sm:px-8 text-center">
        <h1 class="sr-only">{{ config('app.name') }} - Masuk</h1>
        {{-- Di ponsel logo melebar sampai tepi kartu supaya teks di dalamnya tetap terbaca --}}
        @foreach (['light/atlas-logo.svg' => 'dark:hidden', 'dark/atlas-logo-dark.svg' => 'hidden dark:block'] as $logo => $kelas)
            <img src="{{ asset("branding/atlas/{$logo}") }}" width="1500" height="430"
                 alt="ATLAS — Arsip Terpadu Layout dan Aktualisasi Spasial, BPS Kabupaten Sorong Selatan"
                 class="{{ $kelas }} h-auto max-w-none -mx-4 w-[calc(100%+2rem)] sm:mx-auto sm:w-full sm:max-w-[380px] mb-6">
        @endforeach

        @if ($errors->any())
            <div class="bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm rounded-lg px-4 py-2 mb-4 text-left">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="text-left space-y-4">
            @csrf
            <div>
                <label for="username" class="block text-sm font-medium text-teks mb-1">Username</label>
                <input id="username" type="text" name="username" autocomplete="username" value="{{ old('username') }}" required autofocus placeholder="username"
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-teks mb-1">Password</label>
                <div class="relative">
                    <input id="password" type="password" name="password" autocomplete="current-password" required placeholder="password"
                           class="w-full border rounded-lg pl-3 pr-11 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none">
                    <button type="button" id="intip-sandi" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false" aria-controls="password"
                            class="group absolute inset-y-0 right-0 px-3 rounded-r-lg text-teks-2 hover:text-teks">
                        <x-ikon.mata class="w-5 h-5 group-aria-pressed:hidden" />
                        <x-ikon.mata-tertutup class="w-5 h-5 hidden group-aria-pressed:block" />
                    </button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-teks-2">
                <input type="checkbox" name="remember"> Ingat saya
            </label>

            <button type="submit"
                    class="flex items-center justify-center gap-2 w-full bg-aksen text-white font-semibold py-2.5 rounded-lg shadow hover:bg-aksen-kuat transition">
                <x-ikon.masuk class="w-5 h-5" /> MASUK
            </button>
        </form>

        {{-- Placeholder tombol SSO BPS - aktifkan saat integrasi SSO tersedia --}}
        {{-- <a href="{{ url('/sso/redirect') }}"
           class="mt-4 block w-full bg-gradient-to-r from-blue-500 to-cyan-400 text-white font-semibold py-2.5 rounded-lg shadow hover:opacity-90 transition">
            LOGIN SSO BPS
        </a> --}}

        <hr class="my-6">
        <p class="text-xs text-teks-2">&copy; {{ date('Y') }} BPS Kabupaten Sorong Selatan. All rights reserved.</p>
    </div>

</body>
</html>
