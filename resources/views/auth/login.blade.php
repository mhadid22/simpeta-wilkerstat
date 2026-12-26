<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIMPETA Wilkerstat</title>
    @vite('resources/css/app.css')
    {{-- Insert your favicon link here --}}
    <link rel="icon" href="/Logo SIMPETA.ico" type="image/x-icon">
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-slate-200 via-indigo-100 to-pink-200">

    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-8 text-center">
        {{-- <div class="w-16 h-16 mx-auto mb-4 bg-gradient-to-br from-orange-400 to-blue-500 rounded-xl"></div> --}}
        <img src="{{ asset('images/logo-simpeta-full-900.png') }}" alt="Logo SIMPETA" class="w-full h-full object-contain">

        {{-- <h1 class="text-2xl font-extrabold text-indigo-700">SIMPETA WILKERSTAT</h1> --}}
        <p class="text-sm text-gray-500 mt-1 mb-6">
            Sistem Informasi Manajemen Peta Wilkerstat<br>BPS Kabupaten Sorong Selatan
        </p>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-2 mb-4 text-left">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="text-left space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required autofocus placeholder="username"
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="password" required placeholder="password"
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none">
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="remember"> Ingat saya
            </label>

            <button type="submit"
                    class="w-full bg-gradient-to-r from-blue-500 to-cyan-400 text-white font-semibold py-2.5 rounded-lg shadow hover:opacity-90 transition">
                🔑 MASUK
            </button>
        </form>

        {{-- Placeholder tombol SSO BPS - aktifkan saat integrasi SSO tersedia --}}
        {{-- <a href="{{ url('/sso/redirect') }}"
           class="mt-4 block w-full bg-gradient-to-r from-blue-500 to-cyan-400 text-white font-semibold py-2.5 rounded-lg shadow hover:opacity-90 transition">
            LOGIN SSO BPS
        </a> --}}

        <hr class="my-6">
        <p class="text-xs text-gray-400">&copy; {{ date('Y') }} BPS Kabupaten Sorong Selatan. All rights reserved.</p>
    </div>

</body>
</html>
