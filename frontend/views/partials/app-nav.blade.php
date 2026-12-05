{{-- Navbar sederhana untuk halaman pengguna (buyer/seller). Pakai: @include('partials.app-nav') --}}
<nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
    <a href="{{ route('home') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-12 w-auto object-contain">
        <div>
            <span class="text-xl font-bold tracking-wider text-white">Safe<span class="font-light text-gray-300">Asset</span></span>
            <p class="text-[10px] text-gray-400 -mt-1">Your Trusted Property Partner</p>
        </div>
    </a>
    <div class="flex items-center space-x-4 text-sm">
        @auth
            @if(auth()->user()->isSeller())
                <a href="{{ route('properties.index') }}" class="text-gray-300 hover:text-white transition">Listing Saya</a>
                <a href="{{ route('offers.received') }}" class="text-gray-300 hover:text-white transition">Penawaran Masuk</a>
            @elseif(auth()->user()->hasRole('BUYER'))
                <a href="{{ route('offers.mine') }}" class="text-gray-300 hover:text-white transition">Penawaran Saya</a>
            @endif
            <a href="{{ route('transactions.index') }}" class="text-gray-300 hover:text-white transition">Transaksi</a>
            <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil</a>
        @endauth
        @include('partials.notification-bell')
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
        </form>
    </div>
</nav>
