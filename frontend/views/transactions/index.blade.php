<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - SafeAsset</title>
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
        $trxBadge = [
            'AWAITING_ESCROW' => ['Menunggu Pembayaran Escrow', 'bg-amber-100 text-amber-800'],
            'ESCROW_FUNDED'   => ['Dana Escrow Masuk', 'bg-blue-100 text-blue-800'],
            'IN_VERIFICATION' => ['Dalam Verifikasi', 'bg-indigo-100 text-indigo-800'],
            'COMPLETED'       => ['Selesai', 'bg-green-100 text-green-800'],
            'CANCELLED'       => ['Dibatalkan', 'bg-gray-100 text-gray-700'],
            'DISPUTED'        => ['Sengketa', 'bg-red-100 text-red-800'],
        ];
    @endphp

    <main class="max-w-4xl w-full mx-auto px-6 py-10">
        <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
            <div class="bg-navy text-white p-6">
                <h1 class="text-xl font-bold">Daftar Transaksi</h1>
                <p class="text-sm text-gray-300 mt-1">Transaksi yang dimulai setelah tawaran diterima.</p>
            </div>

            <div>
                @forelse($transactions as $t)
                    @php
                        $b = $trxBadge[$t->status->value] ?? [$t->status, 'bg-gray-100 text-gray-700'];
                        $isBuyer = (int) $t->buyer_id === (int) auth()->id();
                    @endphp
                    <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-gray-900">{{ $t->property?->title ?? 'Listing' }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Anda sebagai <b>{{ $isBuyer ? 'Pembeli' : 'Penjual' }}</b>
                                &middot; {{ $isBuyer ? 'Penjual' : 'Pembeli' }}: {{ $isBuyer ? $t->seller?->username : $t->buyer?->username }}
                                &middot; Agent: {{ $t->agent?->username ?? '-' }}
                            </p>
                            <p class="text-sm mt-1">Nilai transaksi: <b class="text-[#9a6b4c]">Rp {{ number_format((float) $t->agreed_price, 0, ',', '.') }}</b></p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Dimulai {{ $t->created_at->locale('id')->diffForHumans() }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded {{ $b[1] }}">{{ $b[0] }}</span>
                            
                            {{-- Aksi Buyer: Hubungi Agent via WA --}}
                            @if($isBuyer && $t->status === 'AWAITING_ESCROW')
                                @php
                                    $agentPhone = $t->agent?->phone ?? '';
                                    $waNumber = preg_replace('/^0/', '62', $agentPhone);
                                    $pesan = "Halo Agen " . $t->agent?->username . ", saya Buyer " . auth()->user()->username . " ingin mengirim bukti transfer untuk Transaksi #" . $t->id . " sebesar Rp " . number_format($t->agreed_price, 0, ',', '.') . ".";
                                    $waLink = "https://wa.me/" . $waNumber . "?text=" . urlencode($pesan);
                                @endphp
                                <a href="{{ $waLink }}" target="_blank" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5 rounded inline-block">
                                    <i class="fa-brands fa-whatsapp mr-1"></i> Hubungi Agent
                                </a>
                            @endif

                            {{-- Aksi Agent: Konfirmasi Dana --}}
                            @if(auth()->user()->isAgent() && $t->status === 'AWAITING_ESCROW')
                                <form action="{{ route('transactions.confirm-funds', $t) }}" method="POST">@csrf
                                    <button class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3 py-1.5 rounded">Konfirmasi Dana Masuk</button>
                                </form>
                            @endif

                            {{-- Aksi Admin: Lepas Dana --}}
                            @if(auth()->user()->isAdmin() && $t->status === 'IN_VERIFICATION')
                                <form action="{{ route('transactions.release', $t) }}" method="POST">@csrf
                                    <button class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5 rounded">Setujui Pelepasan Dana</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-gray-500">Belum ada transaksi.</p>
                @endforelse
            </div>

            @if($transactions->hasPages())
                <div class="p-4">{{ $transactions->links() }}</div>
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