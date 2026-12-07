{{-- Navbar publik utama (Home, Properties, Invest Property). Pakai: @include('partials.public-nav', ['activeNav' => 'home']) --}}
@php
    $activeNav = $activeNav ?? '';
    $navLinkClass = fn (string $key): string => $activeNav === $key
        ? 'text-white border-b-2 border-[#b58360] pb-1'
        : 'hover:text-white transition';
@endphp

<nav class="bg-[#0f172a] text-white px-6 sm:px-8 py-4 flex items-center justify-between md:grid md:grid-cols-[1fr_auto_1fr] md:gap-4 border-b border-gray-700">
    <!-- Logo -->
    <a href="{{ route('home') }}" class="flex items-center space-x-3 shrink-0 md:justify-self-start">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-12 w-auto object-contain">
        <div>
            <span class="text-xl font-bold tracking-wider text-white">Safe<span class="font-light text-gray-300">Asset</span></span>
            <p class="text-[10px] text-gray-400 -mt-1">Your Trusted Property Partner</p>
        </div>
    </a>

    <!-- Menu Tengah -->
    <div class="hidden md:flex md:space-x-5 lg:space-x-8 text-sm font-medium text-gray-300 md:justify-self-center whitespace-nowrap">
        <a href="{{ route('home') }}" class="{{ $navLinkClass('home') }}">Home</a>
        <a href="{{ route('properties.catalog') }}" class="{{ $navLinkClass('properties') }}">Properties</a>
        <a href="{{ route('invest.property') }}" class="{{ $navLinkClass('invest') }}">Invest Property</a>
    @auth
        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition">Dashboard Admin</a>
            <a href="{{ route('admin.audit.log') }}" class="hover:text-white transition">Audit Log</a>
        @elseif(auth()->user()->isAgent())
            <a href="{{ route('agent.dashboard') }}" class="hover:text-white transition">Dashboard Agent</a>
        @endif
    @endauth
    </div>

    <!-- Menu Kanan (Profil & Logout) -->
    <div class="flex items-center space-x-4 md:justify-self-end">
        @auth
            <span class="text-sm text-gray-300 hidden sm:inline whitespace-nowrap">Halo, <b>{{ auth()->user()->username }}</b></span>

            <!-- Tombol krem berubah menjadi tombol Profil Saya saat sudah login -->
            <a href="{{ route('profile') }}" class="bg-[#e2dacb] text-gray-900 font-semibold text-sm px-4 py-2 rounded hover:bg-[#d4c8b4] transition flex items-center space-x-2 whitespace-nowrap">
                <i class="fa-solid fa-user-circle"></i>
                <span>Profil Saya</span>
            </a>

            @include('partials.notification-bell')
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
            </form>
        @else
            <!-- Saat belum login, mengarah ke halaman Login/Daftar -->
            <a href="{{ route('auth.form') }}" class="w-9 h-9 rounded-full bg-gray-700 hover:bg-gray-600 flex items-center justify-center text-gray-200 transition" title="Login / Daftar">
                <i class="fa-regular fa-user text-sm"></i>
            </a>
            <a href="{{ route('auth.form') }}" class="bg-[#e2dacb] text-gray-900 font-semibold text-sm px-4 py-2 rounded hover:bg-[#d4c8b4] transition whitespace-nowrap">
                Masuk / Profil
            </a>
        @endauth
    </div>
</nav>

<!-- Navigasi Mobile (< md) -->
<div class="md:hidden bg-[#0f172a] border-b border-gray-700 px-6 py-2.5 flex items-center justify-center space-x-6 text-xs font-medium text-gray-300 overflow-x-auto whitespace-nowrap">
    <a href="{{ route('home') }}" class="{{ $navLinkClass('home') }}">Home</a>
    <a href="{{ route('properties.catalog') }}" class="{{ $navLinkClass('properties') }}">Properties</a>
    <a href="{{ route('invest.property') }}" class="{{ $navLinkClass('invest') }}">Invest Property</a>
</div>
