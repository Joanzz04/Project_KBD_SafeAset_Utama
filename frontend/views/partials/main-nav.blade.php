{{--
    Navbar TERPADU untuk semua halaman pengguna (di luar Home, Properties, dan Invest Property
    yang memakai partials.public-nav). Otomatis menyesuaikan siapa yang melihat:
      - belum login          -> navbar publik
      - admin                -> navbar admin
      - agent / seller / buyer -> menu sesuai role, dengan tampilan yang sama seperti navbar admin
    Pakai: @include('partials.main-nav')
    Menu aktif ditandai otomatis dari nama route. Untuk mengubah menu, edit array $roleMenu di bawah.
--}}
@guest
    @include('partials.public-nav', ['activeNav' => $activeNav ?? ''])
@else
    @if(auth()->user()->isAdmin())
        @include('partials.admin-nav')
    @else
        @php
            $navUser = auth()->user();

            // Tiap menu: [label, nama route tujuan, pola nama route yang menandai menu ini aktif]
            if ($navUser->isAgent()) {
                $roleMenu = [
                    ['Beranda',          'home',               ['home']],
                    ['Dashboard',        'agent.dashboard',    ['agent.dashboard']],
                    ['Validasi Listing', 'agent.listings',     ['agent.listings*']],
                    ['Transaksi',        'agent.transactions', ['agent.transactions*']],
                ];
            } elseif ($navUser->isSeller()) {
                $roleMenu = [
                    ['Beranda',         'home',               ['home']],
                    ['Properti',        'properties.catalog', ['properties.catalog', 'properties.show']],
                    ['Listing Saya',    'properties.index',   ['properties.index', 'properties.create', 'properties.edit*']],
                    ['Penawaran Masuk', 'offers.received',    ['offers.received']],
                    ['Transaksi',       'transactions.index', ['transactions.*']],
                ];
            } else {
                $roleMenu = [
                    ['Beranda',       'home',               ['home']],
                    ['Properti',      'properties.catalog', ['properties.catalog', 'properties.show']],
                    ['Penawaran Saya', 'offers.mine',       ['offers.mine']],
                    ['Transaksi',     'transactions.index', ['transactions.*']],
                    ['Daftar Jadi Penjual',  'seller.apply',       ['seller.apply*', 'seller.terms']],
                ];
            }
        @endphp
        
        <!-- NAVBAR UNTUK AGENT / SELLER / BUYER -->
        <nav class="bg-[#0f172a] text-white px-8 py-4 flex flex-wrap items-center justify-between gap-y-3 border-b border-gray-700">
            
            <!-- 1. BAGIAN KIRI: Logo -->
            <a href="{{ route('home') }}" class="flex items-center space-x-3 shrink-0">
                <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
                <div>
                    <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
                    <p class="text-[10px] text-gray-400 -mt-1">Your Trusted Property Partner</p>
                </div>
            </a>

            <!-- 2. BAGIAN TENGAH: Menu Role -->
            <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm">
                @foreach($roleMenu as [$label, $routeName, $patterns])
                    @php $isActive = request()->routeIs(...$patterns); @endphp
                    <a href="{{ route($routeName) }}"
                       @if($isActive) aria-current="page" @endif
                       class="{{ $isActive ? 'text-white border-b-2 border-[#b58360] pb-1' : 'text-gray-300 hover:text-white transition' }}">
                       {{ $label }}
                    </a>
                @endforeach
            </div>

            <!-- 3. BAGIAN KANAN: Profil & Aksi -->
            <div class="flex items-center space-x-5 text-sm shrink-0">
                
                <!-- Sapaan Halo, Nama User (DIPERBAIKI) -->
                <span class="text-gray-300">
                    Halo, <span class="font-semibold text-white">{{ $navUser->name ?? $navUser->username ?? 'User' }}</span>
                </span>

                <!-- Tombol Profil Saya (Warna Krem) -->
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
    @endif
@endguest