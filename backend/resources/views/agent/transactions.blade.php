@extends('layouts.app')

@section('title', 'Transaksi Saya')

@section('content')
    <h1 class="text-2xl font-bold text-navy-dark mb-6">Daftar Transaksi</h1>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 text-sm font-medium mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error') || $errors->any())
        <div class="bg-red-600 text-white text-center py-2.5 text-sm font-medium mb-4">{{ session('error') ?: $errors->first() }}</div>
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

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-100 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Properti</th>
                        <th class="px-4 py-3 font-semibold">Pembeli</th>
                        <th class="px-4 py-3 font-semibold">Penjual</th>
                        <th class="px-4 py-3 font-semibold">Nilai</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $t)
                        @php
                            $badge = $trxBadge[$t->status] ?? [$t->status, 'bg-gray-100 text-gray-700'];
                            $isBuyer = (int) $t->buyer_id === (int) auth()->id();
                        @endphp
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="px-4 py-3 font-bold text-navy-dark">{{ $t->property?->title ?? 'Listing' }}</td>
                            <td class="px-4 py-3">{{ $t->buyer?->username ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $t->seller?->username ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium">Rp {{ number_format((float) $t->agreed_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded {{ $badge[1] }}">
                                    {{ $badge[0] }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                {{-- Aksi Buyer --}}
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
                                @elseif($isBuyer && $t->status === 'ESCROW_FUNDED')
                                    <span class="text-xs text-blue-700 font-medium">
                                        <i class="fa-solid fa-shield-halved mr-1"></i> Dana aman di Escrow. Menunggu verifikasi Agent.
                                    </span>

                                {{-- Aksi Seller --}}
                                @elseif(!$isBuyer && !auth()->user()->isAdmin() && !auth()->user()->isAgent() && $t->status === 'AWAITING_ESCROW')
                                    <span class="text-xs text-gray-500">
                                        Menunggu pembayaran Pembeli.
                                    </span>
                                @elseif(!$isBuyer && !auth()->user()->isAdmin() && !auth()->user()->isAgent() && $t->status === 'ESCROW_FUNDED')
                                    <span class="text-xs text-blue-700 font-medium">
                                        <i class="fa-solid fa-check-circle mr-1"></i> Pembeli sudah membayar. Serahkan dokumen ke Agent.
                                    </span>

                                {{-- Aksi Agent --}}
                                @elseif(auth()->user()->isAgent() && $t->status === 'AWAITING_ESCROW')
                                    <form action="{{ route('transactions.confirm-funds', $t) }}" method="POST">@csrf
                                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3 py-1.5 rounded">
                                            Konfirmasi Dana Masuk
                                        </button>
                                    </form>

                                {{-- Aksi Admin --}}
                                @elseif(auth()->user()->isAdmin() && $t->status === 'IN_VERIFICATION')
                                    <form action="{{ route('transactions.release', $t) }}" method="POST">@csrf
                                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5 rounded">
                                            Setujui Pelepasan Dana
                                        </button>
                                    </form>

                                {{-- Default --}}
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-handshake text-4xl mb-3 text-gray-300"></i>
                                <p>Belum ada transaksi berjalan saat ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($transactions->hasPages())
        <div class="mt-4">{{ $transactions->links() }}</div>
    @endif
@endsection