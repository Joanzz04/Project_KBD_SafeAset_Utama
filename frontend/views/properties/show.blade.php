<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $property->title }} - SafeAsset</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy-dark { background-color: #0f172a; }
        .bg-gold { background-color: #9a6b4c; }
        .bg-gold:hover { background-color: #82583d; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

<nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
    <a href="{{ auth()->check() && auth()->user()->isAdmin() ? route('admin.dashboard') : route('home') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
    </a>
    <div class="flex items-center space-x-6 text-sm">
        @if(auth()->check() && auth()->user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="text-gray-300 hover:text-white transition">Dashboard</a>
            <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil Saya</a>
            <span class="text-xs bg-[#b58360] text-white px-2 py-1 rounded uppercase tracking-wide">Admin</span>
            @include('partials.notification-bell')
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
            </form>
        @else
            <a href="{{ route('home') }}" class="text-gray-300 hover:text-white transition">Beranda</a>
            @auth
                @if(auth()->user()->isSeller())
                    <a href="{{ route('properties.index') }}" class="text-gray-300 hover:text-white transition">Listing Saya</a>
                    <a href="{{ route('offers.received') }}" class="text-gray-300 hover:text-white transition">Penawaran Masuk</a>
                    <a href="{{ route('transactions.index') }}" class="text-gray-300 hover:text-white transition">Transaksi</a>
                @elseif(auth()->user()->hasRole('BUYER'))
                    <a href="{{ route('offers.mine') }}" class="text-gray-300 hover:text-white transition">Penawaran Saya</a>
                    <a href="{{ route('transactions.index') }}" class="text-gray-300 hover:text-white transition">Transaksi</a>
                @endif
                <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil</a>
                @include('partials.notification-bell')
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
                </form>
            @else
                <a href="{{ route('auth.form') }}" class="text-gray-300 hover:text-white transition">Masuk / Daftar</a>
            @endauth
        @endif
    </div>
</nav>

<main class="max-w-5xl mx-auto px-6 py-10">

    @if(auth()->check() && auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-500 hover:text-[#9a6b4c]">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Dashboard
        </a>
    @else
        <a href="{{ route('home') }}" class="text-sm text-gray-500 hover:text-[#9a6b4c]">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Beranda
        </a>
    @endif

    @php
        $statusLabels = [
            'PENDING_REVIEW' => 'Menunggu Verifikasi',
            'AVAILABLE' => 'Tayang',
            'RESERVED' => 'Dipesan',
            'SOLD' => 'Terjual',
            'REMOVED' => 'Ditolak / Dihapus',
        ];
        $statusClasses = [
            'PENDING_REVIEW' => 'bg-amber-100 text-amber-800',
            'AVAILABLE' => 'bg-green-100 text-green-800',
            'RESERVED' => 'bg-blue-100 text-blue-800',
            'SOLD' => 'bg-indigo-100 text-indigo-800',
            'REMOVED' => 'bg-red-100 text-red-800',
        ];
    @endphp

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mt-3">
        <div class="h-48 bg-gradient-to-br from-slate-700 via-slate-600 to-[#9a6b4c] flex items-center justify-center">
            <i class="fa-solid fa-house-chimney-window text-6xl text-white/40"></i>
        </div>

        <div class="p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold px-2.5 py-1 rounded {{ $statusClasses[$property->status] ?? 'bg-gray-100 text-gray-700' }}">
                        {{ $statusLabels[$property->status] ?? $property->status }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold text-navy-dark mt-3">{{ $property->title }}</h1>
                    <p class="text-gray-500 text-sm mt-1">
                        <i class="fa-solid fa-location-dot mr-1"></i>
                        {{ $property->district }}, {{ $property->city }}
                    </p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Harga</p>
                    <p class="text-2xl font-bold text-[#9a6b4c] whitespace-nowrap">
                        Rp {{ number_format((float) $property->price, 0, ',', '.') }}
                    </p>
                </div>
            </div>

            @if($property->status === 'PENDING_REVIEW')
                <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-lg p-3 mt-5">
                    <i class="fa-solid fa-hourglass-half mr-1"></i>
                    Listing ini masih menunggu verifikasi admin. Belum tayang untuk publik.
                </div>
            @elseif($property->status === 'REMOVED')
                <div class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg p-3 mt-5">
                    <i class="fa-solid fa-circle-xmark mr-1"></i>
                    Listing ini ditolak atau sudah dihapus oleh admin.
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-7">
                <div class="md:col-span-2">
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-2">Deskripsi</h2>
                    <div class="text-sm text-gray-700 leading-relaxed">
                        @if($property->description)
                            {!! nl2br(e($property->description)) !!}
                        @else
                            <span class="text-gray-400">Tidak ada deskripsi.</span>
                        @endif
                    </div>
                </div>

                <div class="bg-gray-50 rounded-lg border border-gray-200 p-4 text-sm space-y-3">
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wide">Seller</p>
                        <p class="font-semibold text-gray-800">{{ $property->seller?->username ?? 'Seller' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wide">Didaftarkan</p>
                        <p class="text-gray-700">{{ $property->created_at?->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wide">ID Listing</p>
                        <!-- PERUBAHAN ANTI-IDOR: Menampilkan public_id yang acak, bukan ID angka -->
                        <p class="text-gray-700 font-mono text-xs">#{{ substr($property->public_id, 0, 8) }}</p>
                    </div>

                    {{-- FORM PENAWARAN BUYER --}}
                    @auth
                        @if($property->status === 'AVAILABLE' && auth()->user()->hasRole('BUYER'))
                            <div class="pt-3 border-t border-gray-200 mt-3">
                                <p class="text-xs text-gray-400 uppercase tracking-wide mb-2">Ajukan Penawaran</p>
                                
                                @if(isset($myOffer) && $myOffer)
                                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-800">
                                        @if($myOffer->status === 'COUNTERED')
                                            Penjual mengajukan tawaran balik sebesar <b>Rp {{ number_format((float) $myOffer->counter_price, 0, ',', '.') }}</b>.
                                        @else
                                            Tawaran Anda <b>Rp {{ number_format((float) $myOffer->offer_price, 0, ',', '.') }}</b> sedang menunggu tanggapan penjual.
                                        @endif
                                        <a href="{{ route('offers.mine') }}" class="underline font-semibold block mt-1">Lihat penawaran saya</a>
                                    </div>
                                @else
                                    <form action="{{ route('offers.store', $property) }}" method="POST" class="space-y-2">
                                        @csrf
                                        <label for="offer_price" class="sr-only">Nominal penawaran (Rp)</label>
                                        <input type="number" id="offer_price" name="offer_price" value="{{ old('offer_price') }}" min="1" step="0.01" required
                                               placeholder="Nominal tawaran (Rp)"
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]">
                                        @error('offer_price') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                                        <button type="submit" class="w-full bg-gold text-white font-semibold py-2 px-4 rounded-lg text-sm transition shadow">
                                            Kirim Penawaran
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    @endauth

                    {{-- PESAN LOGIN UNTUK GUEST --}}
                    @guest
                        @if($property->status === 'AVAILABLE')
                            <div class="pt-3 border-t border-gray-200 mt-3">
                                <a href="{{ route('auth.form') }}" class="block text-center text-xs font-semibold text-[#9a6b4c] hover:underline">
                                    Masuk sebagai pembeli untuk mengajukan penawaran
                                </a>
                            </div>
                        @endif
                    @endguest

                    {{-- INFO PRIVAT UNTUK SELLER/ADMIN --}}
                    @auth
                        @if(auth()->id() === $property->seller_id || auth()->user()->isAdmin())
                            <div class="pt-3 border-t border-gray-200">
                                <p class="text-xs text-gray-400 uppercase tracking-wide mb-1">Alamat Lengkap (Privat)</p>
                                <p class="text-gray-700 text-xs leading-relaxed">{{ $property->full_address ?: '—' }}</p>
                            </div>
                            @if($property->certificate)
                                <div class="pt-3 border-t border-gray-200">
                                    <a href="{{ route('properties.certificate', $property) }}"
                                       class="inline-flex items-center text-xs font-semibold text-[#9a6b4c] hover:underline">
                                        <i class="fa-solid fa-file-shield mr-1"></i> Unduh Sertifikat
                                    </a>
                                </div>
                            @endif
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="bg-navy-dark text-gray-400 text-xs py-6 mt-10 border-t border-gray-700">
    <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between">
        <p><i class="fa-solid fa-shield-alt mr-1"></i> SafeAsset Protocol</p>
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
    </div>
</footer>

</body>
</html>