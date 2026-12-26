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

    <div class="bg-permukaan rounded-2xl shadow-xl w-full max-w-md p-8 text-center">
        <img src="{{ asset('branding/atlas/light/atlas-symbol.svg') }}" alt="" width="96" height="96" class="mx-auto dark:hidden">
        <img src="{{ asset('branding/atlas/dark/atlas-symbol-dark.svg') }}" alt="" width="96" height="96" class="mx-auto hidden dark:block">

        <h1 class="text-4xl font-extrabold tracking-wide text-teks mt-2">{{ config('app.name') }}</h1>
        <p class="text-sm text-teks-2 mt-1 mb-6">
            Arsip Terpadu Layout dan Aktualisasi Spasial<br>BPS Kabupaten Sorong Selatan<br>
            <em>Satu Pusat, Seluruh Peta Terjaga.</em>
        </p>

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
                    <button type="button" id="intip-sandi" aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="password"
                            class="group absolute inset-y-0 right-0 px-3 rounded-r-lg text-teks-2 hover:text-teks">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18" class="hidden group-aria-pressed:block"/></svg>
                    </button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-teks-2">
                <input type="checkbox" name="remember"> Ingat saya
            </label>

            <button type="submit"
                    class="w-full bg-aksen text-white font-semibold py-2.5 rounded-lg shadow hover:bg-aksen-kuat transition">
                🔑 MASUK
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
