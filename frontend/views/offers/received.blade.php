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

    @include('partials.app-nav')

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
                        $listPrice = (float) $offer->property?->price;
                        $diff = $listPrice > 0 ? (((float) $offer->offer_price - $listPrice) / $listPrice) * 100 : null;
                    @endphp
                    <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-gray-900">{{ $offer->property?->title ?? 'Listing' }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">Dari <b>{{ $offer->buyer?->username ?? 'pembeli' }}</b> &middot; Harga listing Rp {{ number_format($listPrice, 0, ',', '.') }}</p>
                            <p class="text-sm mt-1">
                                Tawaran: <b class="text-[#9a6b4c]">Rp {{ number_format((float) $offer->offer_price, 0, ',', '.') }}</b>
                                @if($diff !== null)
                                    <span class="text-xs {{ $diff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $diff >= 0 ? '+' : '' }}{{ number_format($diff, 1, ',', '.') }}%)</span>
                                @endif
                            </p>
                            <p class="text-[11px] text-gray-400 mt-0.5">{{ $offer->created_at->locale('id')->diffForHumans() }}</p>
                            @if(in_array($offer->status, ['SUBMITTED', 'COUNTERED']) && $offer->expires_at)
                                <p class="text-[11px] text-gray-500 mt-0.5">Berlaku sampai {{ $offer->expires_at->locale('id')->translatedFormat('d M Y H:i') }} WIB</p>
                            @endif
                            @if($offer->counter_price)
                                <p class="text-xs text-blue-700 mt-1">Tawar-balik: <b>Rp {{ number_format((float) $offer->counter_price, 0, ',', '.') }}</b></p>
                            @endif
                        </div>
                        <div class="flex items-center space-x-3">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded {{ $b[1] }}">{{ $b[0] }}</span>
                            @if($offer->status === 'SUBMITTED' && $offer->expires_at?->isFuture())
                                <form action="{{ route('offers.accept', $offer) }}" method="POST"
                                      onsubmit="return confirm('Terima tawaran ini? Transaksi akan dimulai, listing menjadi Dipesan, dan tawaran lain otomatis ditolak.');">
                                    @csrf
                                    <button type="submit" class="bg-green-700 hover:bg-green-800 text-white text-xs font-semibold px-3 py-1.5 rounded transition">Terima</button>
                                </form>
                                <form action="{{ route('offers.reject', $offer) }}" method="POST"
                                      onsubmit="return confirm('Tolak tawaran ini?');">
                                    @csrf
                                    <button type="submit" class="bg-red-700 hover:bg-red-800 text-white text-xs font-semibold px-3 py-1.5 rounded transition">Tolak</button>
                                </form>
                                <form action="{{ route('offers.counter', $offer) }}" method="POST" class="flex items-center gap-1"
                                      onsubmit="return confirm('Kirim tawaran balik ini dengan masa berlaku 72 jam?');">
                                    @csrf
                                    <label for="counter_price_{{ $offer->id }}" class="sr-only">Harga tawar-balik</label>
                                    <input id="counter_price_{{ $offer->id }}" name="counter_price" type="number" min="1" step="0.01" required placeholder="Harga balik"
                                           class="w-32 border border-gray-300 rounded px-2 py-1 text-xs">
                                    <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold px-3 py-1.5 rounded transition">Tawar balik</button>
                                </form>
                            @elseif($offer->display_status === 'COUNTERED')
                                <span class="text-xs text-blue-700 font-medium">Menunggu tanggapan pembeli</span>
                            @elseif($offer->status === 'ACCEPTED')
                                <a href="{{ route('transactions.index') }}" class="text-xs text-[#9a6b4c] hover:underline font-semibold">Lihat transaksi</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-gray-500">Belum ada penawaran untuk listing Anda.</p>
                @endforelse
            </div>

            @if($offers->hasPages())
                <div class="p-4">{{ $offers->links() }}</div>
            @endif
        </div>
    </main>

    <footer class="bg-navy-dark text-gray-400 text-center py-4 text-xs">
        &copy; 2026 SafeAsset Protocol. All rights reserved.
    </footer>
</body>
</html>
