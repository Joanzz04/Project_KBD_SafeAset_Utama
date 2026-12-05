<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SafeAsset')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy { background-color: #1e293b; }
        .bg-navy-dark { background-color: #0f172a; }
        .bg-gold { background-color: #9a6b4c; }
        .bg-gold:hover { background-color: #82583d; }
        .text-gold { color: #b58360; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans min-h-screen flex flex-col">

    <!-- NAVBAR UNIVERSAL -->
    <nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
        <a href="{{ auth()->check() && auth()->user()->isAdmin() ? route('admin.dashboard') : route('home') }}" class="flex items-center space-x-3">
            <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-12 w-auto object-contain">
            <div>
                <span class="text-xl font-bold tracking-wider text-white">Safe<span class="font-light text-gray-300">Asset</span></span>
                <p class="text-[10px] text-gray-400 -mt-1">Your Trusted Property Partner</p>
            </div>
        </a>

        <div class="flex items-center space-x-6 text-sm font-medium">
            @auth
                @unless(auth()->user()->isAdmin())
                    <a href="{{ route('home') }}" class="text-gray-300 hover:text-white transition">Beranda</a>
                @endunless

                <!-- Menu Khusus Admin -->
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Dashboard</a>
                    <a href="{{ route('admin.account-requests.index') }}" class="{{ request()->routeIs('admin.account-requests.*') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Pengajuan Akun</a>
                    <a href="{{ route('admin.password-resets.index') }}" class="text-gray-300 hover:text-white transition">Permintaan Reset</a>
                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Daftar Akun</a>
                    <a href="{{ route('admin.audit.log') }}" class="{{ request()->routeIs('admin.audit.log') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Audit Log</a>
                    <a href="{{ route('admin.agents.index') }}" class="{{ request()->routeIs('admin.agents.*') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Kelola Agent</a>
                    <a href="{{ route('admin.properties') }}" class="{{ request()->routeIs('admin.properties*') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Verifikasi Properti</a>
                    <a href="{{ route('admin.seller-applications.index') }}" class="{{ request()->routeIs('admin.seller-applications.*') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Verifikasi Seller</a>
                    <span class="text-xs bg-[#9a6b4c] text-white px-2 py-1 rounded uppercase tracking-wide">Admin</span>
                <!-- Menu Khusus Agent -->
                @elseif(auth()->user()->isAgent())
                    <a href="{{ route('agent.dashboard') }}" class="{{ request()->routeIs('agent.dashboard') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Dashboard Agent</a>
                    <a href="{{ route('agent.listings') }}" class="{{ request()->routeIs('agent.listings*') ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">Validasi Listing</a>
                    <span class="text-xs bg-blue-600 text-white px-2 py-1 rounded uppercase tracking-wide">Agent</span>
                @endif

                <a href="{{ route('profile') }}" class="bg-[#e2dacb] text-gray-900 font-semibold text-sm px-4 py-2 rounded hover:bg-[#d4c8b4] transition flex items-center space-x-2">
                    <i class="fa-solid fa-user-circle"></i>
                    <span>Profil Saya</span>
                </a>

                @include('partials.notification-bell')
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
                </form>
            @else
                <a href="{{ route('auth.form') }}" class="bg-[#e2dacb] text-gray-900 font-semibold text-sm px-4 py-2 rounded hover:bg-[#d4c8b4] transition">
                    Masuk / Profil
                </a>
            @endauth
        </div>
    </nav>

    <!-- Notifikasi Flash -->
    @if(session('success'))
        <div id="flash-alert" class="bg-green-600 text-white text-center py-2.5 text-sm font-medium transition-opacity duration-500 ease-out">
            {{ session('success') }}
        </div>
        <script>
            setTimeout(() => {
                const alertBox = document.getElementById('flash-alert');
                if (alertBox) {
                    alertBox.style.opacity = '0';
                    setTimeout(() => alertBox.remove(), 500);
                }
            }, 3000);
        </script>
    @endif

    @if(session('error'))
        <div class="bg-red-600 text-white text-center py-2.5 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 text-sm max-w-4xl mx-auto mt-4 rounded">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
            </ul>
        </div>
    @endif

    <!-- KONTEN UTAMA -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-6 py-8">
        @yield('content')
    </main>

    <!-- FOOTER -->
    <footer class="bg-navy-dark text-gray-400 text-center py-4 text-xs mt-auto">
        &copy; 2026 SafeAsset Protocol. All rights reserved.
    </footer>

</body>
</html>