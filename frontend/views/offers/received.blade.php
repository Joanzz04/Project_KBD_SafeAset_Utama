<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penawaran Masuk - SafeAsset</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy { background-color: #1e293b; }
        .bg-navy-dark { background-color: #0f172a; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans min-h-screen flex flex-col justify-between">

    @include('partials.main-nav')

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 text-sm font-medium">{{ session('success') }}</div>
    @endif
    @if(session('error') || $errors->any())
        <div class="bg-red-600 text-white text-center py-2.5 text-sm font-medium">{{ session('error') ?: $errors->first() }}</div>
    @endif

    @php
        $offerBadge = [
            'SUBMITTED' => ['Menunggu', 'bg-amber-100 text-amber-800'],
            'ACCEPTED'  => ['Diterima', 'bg-green-100 text-green-800'],
            'REJECTED'  => ['Ditolak', 'bg-red-100 text-red-800'],
            'WITHDRAWN' => ['Dibatalkan pembeli', 'bg-gray-100 text-gray-700'],
            'COUNTERED' => ['Ditawar Balik', 'bg-blue-100 text-blue-800'],
            'EXPIRED'   => ['Kedaluwarsa', 'bg-gray-100 text-gray-700'],
        ];
    @endphp

    <main class="max-w-4xl w-full mx-auto px-6 py-10">
        <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
            <div class="bg-navy text-white p-6">
                <h1 class="text-xl font-bold">Penawaran Masuk</h1>
                <p class="text-sm text-gray-300 mt-1">Tawaran dari pembeli untuk listing Anda. Menerima tawaran akan memulai transaksi dan memesan listing.</p>
            </div>

            <div>
                @forelse($offers as $offer)
                    @php
                        $b = $offerBadge[$offer->display_status] ?? [$offer->display_status, 'bg-gray-100 text-gray-700'];
                    @endphp
                    <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-gray-900">{{ $offer->property?->title ?? 'Listing' }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">Dari <b>{{ $offer->buyer?->username }}</b></p>
                            
                            <p class="text-sm mt-1">
                                @if($offer->status === 'COUNTERED')
                                    Tawaran Anda: <b class="text-blue-700">Rp {{ number_format((float) $offer->counter_price, 0, ',', '.') }}</b>
                                @else
                                    Tawaran Pembeli: <b class="text-[#9a6b4c]">Rp {{ number_format((float) $offer->offer_price, 0, ',', '.') }}</b>
                                @endif
                            </p>

                            <button type="button" class="text-xs text-blue-600 hover:underline mt-1" onclick="document.getElementById('history-{{ $offer->id }}').classList.toggle('hidden')">
                                <i class="fa-solid fa-clock-rotate-left mr-1"></i> Lihat Riwayat
                            </button>

                            <div id="history-{{ $offer->id }}" class="hidden mt-2 bg-gray-50 p-3 rounded text-xs space-y-2 border">
                                @foreach($offer->negotiations as $nego)
                                    <div class="flex justify-between border-b pb-1">
                                        <span class="font-semibold">{{ $nego->actor_role }}</span>
                                        <span>Rp {{ number_format($nego->price, 0, ',', '.') }}</span>
                                        <span class="text-gray-400">{{ $nego->created_at->format('d M H:i') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-3">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded {{ $b[1] }}">{{ $b[0] }}</span>
                            
                            @if($offer->status === 'SUBMITTED')
                                <form action="{{ route('offers.accept', $offer) }}" method="POST" class="inline">@csrf <button class="bg-green-700 text-white text-xs font-semibold px-3 py-1.5 rounded">Terima</button></form>
                                <form action="{{ route('offers.reject', $offer) }}" method="POST" class="inline">@csrf <button class="bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded">Tolak</button></form>
                                <form action="{{ route('offers.counter', $offer) }}" method="POST" class="inline flex items-center gap-1">@csrf 
                                    <input type="number" name="counter_price" required placeholder="Harga balik" class="w-24 border border-gray-300 rounded px-2 py-1 text-xs">
                                    <button type="submit" class="bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded">Tawar Balik</button>
                                </form>
                            @elseif($offer->status === 'COUNTERED')
                                <span class="text-xs text-blue-700 font-medium">Menunggu tanggapan pembeli</span>
                            @elseif($offer->status === 'ACCEPTED')
                                <div class="text-right">
                                    <p class="text-xs text-blue-700 font-medium mb-1">Menunggu Pembayaran Pembeli</p>
                                    <a href="{{ route('transactions.index') }}" class="text-xs text-blue-600 hover:underline font-semibold">Lihat Detail Transaksi</a>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-gray-500">Belum ada penawaran.</p>
                @endforelse
            </div>

            @if($offers->hasPages())
                <div class="p-4">{{ $offers->links() }}</div>
            @endif
        </div>
    </main>

    <!-- FOOTER RESPONSIVE -->
    <footer class="bg-[#0f172a] text-gray-400 text-xs py-6 mt-auto w-full border-t border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
        
        <!-- KIRI: Brand & Console -->
        <p class="flex items-center">
            <i class="fa-solid fa-shield-alt mr-2 text-gray-500 text-sm"></i>
            <span>
                SafeAsset Protocol 
                @auth
                    — {{ auth()->user()->isAgent() ? 'Agent' : (auth()->user()->isSeller() ? 'Seller' : 'Buyer') }} Console
                @endauth
            </span>
        </p>

        <!-- KANAN: Copyright -->
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
        
    </div>
</footer>
</body>
</html>