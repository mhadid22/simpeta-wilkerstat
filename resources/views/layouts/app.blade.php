<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - @yield('title', 'Beranda')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Insert your favicon link here --}}
    <link rel="icon" href="/Logo SIMPETA.ico" type="image/x-icon">
    @stack('styles')
</head>
<body class="bg-gray-100 font-sans" x-data="{ sidebarOpen: window.innerWidth >= 768 }">

    {{-- Hanya <main> yang ter-scroll; sidebar, header, dan footer diam di tempat --}}
    <div class="flex h-dvh overflow-hidden">

        {{-- ============ SIDEBAR ============ --}}
        <aside :class="sidebarOpen ? 'w-64' : 'w-0 md:w-20'"
               class="bg-slate-900 text-slate-200 flex-shrink-0 transition-all duration-200 overflow-x-hidden overflow-y-auto">
            <div class="flex items-center gap-2 px-5 py-4 border-b border-slate-800">
                <img src="{{ asset('images/logo-simpeta-128.png') }}" alt="Logo {{ config('app.name') }}" class="w-8 h-8 object-contain">
                <span x-show="sidebarOpen" class="font-bold text-lg whitespace-nowrap">{{ config('app.name') }}</span>
            </div>

            <nav class="mt-4 space-y-1 px-2">
                @php
                    $menu = [
                        ['route' => 'home', 'icon' => '🏠', 'label' => 'Beranda'],
                        ['route' => 'peta.index', 'icon' => '🗺️', 'label' => 'Peta Wilkerstat'],
                        ['route' => 'mfd.index', 'icon' => '📄', 'label' => 'Master File Desa'],
                        ['route' => 'profile.index', 'icon' => '👤', 'label' => 'Profil'],
                    ];
                @endphp

                @foreach ($menu as $item)
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm hover:bg-slate-800 transition
                              {{ request()->routeIs($item['route']) ? 'bg-blue-600 text-white' : 'text-slate-300' }}">
                        <span>{{ $item['icon'] }}</span>
                        <span x-show="sidebarOpen" class="whitespace-nowrap">{{ $item['label'] }}</span>
                    </a>
                @endforeach

                @if (auth()->user()->isAdministrator())
                    <a href="{{ route('pengaturan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm hover:bg-slate-800 transition
                              {{ request()->routeIs('pengaturan.*') ? 'bg-blue-600 text-white' : 'text-slate-300' }}">
                        <span>⚙️</span>
                        <span x-show="sidebarOpen" class="whitespace-nowrap">Pengaturan</span>
                    </a>
                @endif
            </nav>
        </aside>

        {{-- ============ MAIN AREA ============ --}}
        <div class="flex-1 flex flex-col min-w-0">

            {{-- Topbar --}}
            <header class="bg-white border-b px-4 py-3 flex items-center justify-between gap-3 flex-shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = !sidebarOpen" aria-label="Buka atau tutup menu"
                            class="text-gray-500 hover:text-gray-800 text-xl">
                        ☰
                    </button>
                    <p class="font-semibold text-gray-800 truncate">@yield('title', 'Beranda')</p>
                </div>

                <div class="relative flex items-center gap-3 flex-shrink-0" x-data="{ open: false }">
                    <button @click="open = !open" class="flex items-center gap-2">
                        <div class="w-9 h-9 rounded-full bg-gray-300 flex items-center justify-center text-sm font-semibold text-gray-700">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="text-left hidden sm:block">
                            <div class="text-sm font-semibold text-gray-800">{{ auth()->user()->name }}</div>
                            <div class="text-xs text-orange-500 uppercase">{{ auth()->user()->role }}</div>
                        </div>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak
                         class="absolute right-0 top-full mt-2 bg-white border rounded-lg shadow-lg w-44 py-1 z-50">
                        <a href="{{ route('profile.index') }}" class="block px-4 py-2 text-sm hover:bg-gray-100">Profil Saya</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left block px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 min-h-0 overflow-y-auto">
            {{-- Flash message --}}
            @if (session('status'))
                <div class="mx-4 mt-4 bg-green-100 border border-green-300 text-green-800 text-sm px-4 py-2 rounded-lg">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-4 mt-4 bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2 rounded-lg" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="p-4 md:p-6">
                @yield('content')
            </div>
            </main>

            <footer class="bg-white border-t px-4 py-2 text-center text-[11px] sm:text-xs text-gray-500 flex-shrink-0">
                &copy;2026 Tim TI BPS Sorsel with love
                <svg role="img" aria-label="hati" viewBox="0 0 24 24" fill="currentColor" class="inline w-3.5 h-3.5 align-text-bottom text-red-500"><path d="M12 21s-7.5-4.6-10-9.3C.4 8.5 1.9 4.5 5.6 4c2.5-.3 4.7 1 6.4 3.3C13.7 5 15.9 3.7 18.4 4c3.7.5 5.2 4.5 3.6 7.7C19.5 16.4 12 21 12 21z"/></svg>
                and coffee
                <svg role="img" aria-label="kopi" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline w-3.5 h-3.5 align-text-bottom text-amber-800"><path d="M4 9h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 2v3M12 2v3"/></svg>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
