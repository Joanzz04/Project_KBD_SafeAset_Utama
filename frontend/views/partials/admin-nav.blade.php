{{--
    Navbar ADMIN terpadu: dipakai di SEMUA halaman admin supaya menu, urutan, dan tampilannya sama.
    Pakai: @include('partials.admin-nav')
    Menu aktif ditandai otomatis dari nama route, jadi tidak perlu parameter.
    Untuk menambah menu admin baru, cukup tambah satu baris di $adminMenu.
--}}
@php
    // [label, nama route tujuan, pola nama route yang menandai menu ini aktif]
    $adminMenu = [
        ['Dashboard',           'admin.dashboard',                 ['admin.dashboard']],
        ['Pengajuan Akun',      'admin.account-requests.index',    ['admin.account-requests.*']],
        ['Permintaan Reset',    'admin.password-resets.index',     ['admin.password-resets.*']],
        ['Daftar Akun',         'admin.users.index',               ['admin.users.*']],
        ['Verifikasi Seller',   'admin.seller-applications.index', ['admin.seller-applications.*']],
        ['Kelola Akun Tidak Aktif', 'admin.inactive-users.index', ['admin.inactive-users.*']],
        ['Kelola Agent',        'admin.agents.index',              ['admin.agents.*']],
        ['Audit Log',           'admin.audit.log',                 ['admin.audit.log', 'audit.log']],
    ];
@endphp

<nav class="bg-[#0f172a] text-white px-8 py-4 flex flex-wrap items-center justify-between gap-y-3 border-b border-gray-700">
    
    <!-- 1. BAGIAN KIRI: Logo -->
    <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3 shrink-0">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <div>
            <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
            <p class="text-[10px] text-gray-400 -mt-1">Your Trusted Property Partner</p>
        </div>
    </a>

    <!-- 2. BAGIAN TENGAH: Menu Fitur -->
    <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm">
        @foreach($adminMenu as [$label, $routeName, $patterns])
            @php $isActive = request()->routeIs(...$patterns); @endphp
            <a href="{{ route($routeName) }}"
               @if($isActive) aria-current="page" @endif
               class="{{ $isActive ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">
               {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- 3. BAGIAN KANAN: Profil & Aksi -->
    <div class="flex items-center space-x-4 text-sm shrink-0">
        <!-- Sapaan -->
        <span class="text-gray-300">
            Halo, <span class="font-semibold text-white">{{ auth()->user()->name ?? 'Admin' }}</span>
        </span>

        <!-- Tombol Profil Saya -->
        <a href="{{ route('profile') }}" class="flex items-center bg-[#e2dacb] hover:bg-[#d4c8b4] text-gray-900 font-semibold px-4 py-2 rounded transition">
            <i class="fa-solid fa-circle-user text-lg mr-2"></i> Profil Saya
        </a>

        <!-- Lonceng Notifikasi -->
        @include('partials.notification-bell')

        <!-- Tombol Logout -->
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded transition">Logout</button>
        </form>
    </div>

</nav>