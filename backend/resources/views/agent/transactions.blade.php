@extends('layouts.app')

@section('title', 'Transaksi Saya')

@section('content')
    <h1 class="text-2xl font-bold text-navy-dark mb-6">Transaksi yang Saya Tangani</h1>

    @php
        $trxLabel = [
            'AWAITING_ESCROW' => 'Menunggu Pembayaran Escrow',
            'ESCROW_FUNDED'   => 'Dana Escrow Masuk',
            'IN_VERIFICATION' => 'Dalam Verifikasi',
            'COMPLETED'       => 'Selesai',
            'CANCELLED'       => 'Dibatalkan',
            'DISPUTED'        => 'Sengketa',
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
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $t)
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="px-4 py-3 font-bold text-navy-dark">{{ $t->property?->title ?? 'Listing' }}</td>
                            <td class="px-4 py-3">{{ $t->buyer?->username ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $t->seller?->username ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium">Rp {{ number_format((float) $t->agreed_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ $trxLabel[$t->status] ?? $t->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">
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
