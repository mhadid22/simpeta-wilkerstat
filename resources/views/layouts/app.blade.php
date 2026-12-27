<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - @yield('title', 'Beranda')</title>
    @include('partials.tema')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-latar text-teks font-sans" x-data="{ sidebarOpen: window.innerWidth >= 768 }">

    {{-- Hanya <main> yang ter-scroll; sidebar, header, dan footer diam di tempat --}}
    <div class="flex h-dvh overflow-hidden">

        {{-- ============ SIDEBAR ============ --}}
        <aside :class="sidebarOpen ? 'w-64' : 'w-0 md:w-20'"
               class="bg-navy text-slate-200 border-r border-white/10 flex-shrink-0 transition-all duration-200 overflow-x-hidden overflow-y-auto">
            {{-- Sidebar selalu navy, jadi selalu memakai logo untuk latar gelap --}}
            <a href="{{ route('home') }}" class="flex items-center justify-center h-20 px-4 border-b border-white/10">
                <img x-show="sidebarOpen" src="{{ asset('branding/atlas/dark/atlas-logo-dark.svg') }}" width="1500" height="430"
                     alt="ATLAS — Arsip Terpadu Layout dan Aktualisasi Spasial" class="w-full h-auto">
                <img x-show="!sidebarOpen" x-cloak src="{{ asset('branding/atlas/dark/atlas-symbol-dark.svg') }}" width="512" height="512"
                     alt="ATLAS" class="w-10 h-10 max-w-none">
            </a>

            <nav class="mt-4 space-y-1 px-2" aria-label="Menu utama">
                @php
                    // Item dengan 'children' menjadi grup yang bisa dibuka dan ditutup
                    $menu = [
                        ['route' => 'home', 'icon' => 'rumah', 'label' => 'Beranda'],
                        ['route' => 'peta.index', 'icon' => 'peta', 'label' => 'Peta Wilkerstat'],
                        ['icon' => 'lapisan', 'label' => 'Master', 'children' => [
                            ['route' => 'mfd.index', 'label' => 'Master File Desa'],
                            ['route' => 'subsls.index', 'label' => 'Master SubSLS'],
                        ]],
                        ['route' => 'profile.index', 'icon' => 'pengguna', 'label' => 'Profil'],
                    ];
                    if (auth()->user()->isAdministrator()) {
                        $menu[] = ['route' => 'pengaturan.index', 'icon' => 'pengaturan', 'label' => 'Pengaturan'];
                    }
                    $kelasItem = 'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition ';
                    $kelasAktif = fn (bool $aktif) => $aktif ? 'bg-hijau text-white' : 'text-slate-300 hover:bg-white/10';
                @endphp

                @foreach ($menu as $item)
                    @if (isset($item['children']))
                        @php($grupAktif = request()->routeIs(array_column($item['children'], 'route')))
                        <div x-data="{ buka: @js($grupAktif) }">
                            <button type="button" title="{{ $item['label'] }}" aria-controls="menu-{{ $loop->index }}"
                                    :aria-expanded="buka && sidebarOpen"
                                    @click="buka = sidebarOpen ? !buka : true; sidebarOpen = true"
                                    :class="[!sidebarOpen && 'justify-center', !sidebarOpen && @js($grupAktif) ? 'bg-hijau text-white' : 'text-slate-300 hover:bg-white/10']"
                                    class="{{ $kelasItem }} w-full">
                                <x-dynamic-component :component="'ikon.'.$item['icon']" class="w-5 h-5 shrink-0" />
                                <span x-show="sidebarOpen" class="flex-1 text-left whitespace-nowrap">{{ $item['label'] }}</span>
                                <x-ikon.panah-bawah x-show="sidebarOpen" x-bind:class="buka && 'rotate-180'" class="transition" />
                            </button>
                            <div id="menu-{{ $loop->index }}" x-show="buka && sidebarOpen" @unless ($grupAktif) x-cloak @endunless class="mt-1 space-y-1 pl-8">
                                @foreach ($item['children'] as $anak)
                                    @php($aktif = request()->routeIs($anak['route']))
                                    <a href="{{ route($anak['route']) }}" @if ($aktif) aria-current="page" @endif
                                       class="{{ $kelasItem }} {{ $kelasAktif($aktif) }} whitespace-nowrap">{{ $anak['label'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        @php($aktif = request()->routeIs($item['route']))
                        <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" :class="!sidebarOpen && 'justify-center'" @if ($aktif) aria-current="page" @endif
                           class="{{ $kelasItem }} {{ $kelasAktif($aktif) }}">
                            <x-dynamic-component :component="'ikon.'.$item['icon']" class="w-5 h-5 shrink-0" />
                            <span x-show="sidebarOpen" class="whitespace-nowrap">{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        </aside>

        {{-- ============ MAIN AREA ============ --}}
        <div class="flex-1 flex flex-col min-w-0">

            {{-- Topbar --}}
            <header class="bg-permukaan border-b px-4 py-3 flex items-center justify-between gap-3 flex-shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = !sidebarOpen" aria-label="Buka atau tutup menu" title="Buka atau tutup menu"
                            class="p-1 text-teks-2 hover:text-teks">
                            <x-ikon.menu class="w-5 h-5" />
                    </button>
                    <h1 class="font-semibold text-teks truncate">@yield('title', 'Beranda')</h1>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                <x-tema />
                <div class="relative flex items-center gap-3" x-data="{ open: false }">
                    <button @click="open = !open" aria-label="Menu profil" class="flex items-center gap-2">
                        <div class="w-9 h-9 rounded-full bg-permukaan-2 flex items-center justify-center text-sm font-semibold text-teks">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="text-left hidden sm:block">
                            <div class="text-sm font-semibold text-teks">{{ auth()->user()->name }}</div>
                            <div class="text-xs text-peringatan uppercase">{{ auth()->user()->role }}</div>
                        </div>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak
                         class="absolute right-0 top-full mt-2 bg-permukaan border rounded-lg shadow-lg w-44 py-1 z-50">
                        <a href="{{ route('profile.index') }}" class="block px-4 py-2 text-sm hover:bg-permukaan-2">Profil Saya</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left block px-4 py-2 text-sm text-bahaya hover:bg-permukaan-2">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
                </div>
            </header>

            <main class="flex-1 min-h-0 overflow-y-auto">
            {{-- Flash message --}}
            @if (session('status'))
                <div class="mx-4 mt-4 bg-sukses-latar border border-sukses/40 text-sukses text-sm px-4 py-2 rounded-lg">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-4 mt-4 bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm px-4 py-2 rounded-lg" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="p-4 md:p-6">
                @yield('content')
            </div>
            </main>

            <footer class="bg-permukaan border-t px-4 py-2 text-center text-[11px] sm:text-xs text-teks-2 flex-shrink-0">
                &copy;2026 Tim TI BPS Sorsel with
                <svg role="img" aria-label="hati" viewBox="0 0 24 24" fill="currentColor" class="inline w-3.5 h-3.5 align-text-bottom text-red-500"><path d="M12 21s-7.5-4.6-10-9.3C.4 8.5 1.9 4.5 5.6 4c2.5-.3 4.7 1 6.4 3.3C13.7 5 15.9 3.7 18.4 4c3.7.5 5.2 4.5 3.6 7.7C19.5 16.4 12 21 12 21z"/></svg>
                and
                <svg role="img" aria-label="kopi" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline w-3.5 h-3.5 align-text-bottom text-peringatan"><path d="M4 9h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 2v3M12 2v3"/></svg>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
