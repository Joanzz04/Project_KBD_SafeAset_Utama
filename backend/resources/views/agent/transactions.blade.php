
@extends('layouts.app')

@section('title', 'Transaksi Saya')

@section('content')
    <h1 class="text-2xl font-bold text-navy-dark mb-6">
        Daftar Transaksi
    </h1>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 text-sm font-medium mb-4 rounded">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="bg-red-600 text-white text-center py-2.5 text-sm font-medium mb-4 rounded">
            {{ session('error') ?: $errors->first() }}
        </div>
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
                            $status = $t->status;

                            $badge = $trxBadge[$status->value]
                                ?? [$status->label(), 'bg-gray-100 text-gray-700'];
                        @endphp

                        <tr class="border-b border-gray-100 hover:bg-gray-50">

                            <td class="px-4 py-3 font-bold text-navy-dark">
                                {{ $t->property?->title ?? 'Listing' }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $t->buyer?->username ?? '-' }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $t->seller?->username ?? '-' }}
                            </td>

                            <td class="px-4 py-3 font-medium">
                                Rp {{ number_format((float) $t->agreed_price, 0, ',', '.') }}
                            </td>

                            <td class="px-4 py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded {{ $badge[1] }}">
                                    {{ $badge[0] }}
                                </span>
                            </td>

                            <td class="px-4 py-3">

                                {{-- Menunggu pembayaran Buyer --}}
                                @if($status === \App\Enums\TransactionStatus::AWAITING_ESCROW)

                                    <span class="text-xs text-amber-700 font-medium">
                                        <i class="fa-solid fa-clock mr-1"></i>
                                        Menunggu pembayaran Buyer.
                                    </span>

                                {{-- Dana sudah masuk Escrow --}}
                                @elseif($status === \App\Enums\TransactionStatus::ESCROW_FUNDED)

                                    <a href="{{ route('agent.tx.show', $t) }}"
                                       class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded inline-block">
                                        <i class="fa-solid fa-file-circle-check mr-1"></i>
                                        Periksa Dokumen
                                    </a>

                                {{-- Verifikasi selesai, Agent melanjutkan pencairan --}}
                                @elseif($status === \App\Enums\TransactionStatus::IN_VERIFICATION)

                                    <a href="{{ route('agent.tx.show', $t) }}"
                                       class="inline-block rounded bg-green-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-800">
                                        Lanjutkan &amp; Cairkan Escrow
                                    </a>

                                {{-- Transaksi selesai --}}
                                @elseif($status === \App\Enums\TransactionStatus::COMPLETED)

                                    <span class="text-xs text-green-700 font-medium">
                                        <i class="fa-solid fa-circle-check mr-1"></i>
                                        Transaksi selesai.
                                    </span>

                                {{-- Transaksi dibatalkan --}}
                                @elseif($status === \App\Enums\TransactionStatus::CANCELLED)

                                    <span class="text-xs text-gray-500">
                                        Transaksi dibatalkan.
                                    </span>

                                {{-- Transaksi sengketa --}}
                                @elseif($status === \App\Enums\TransactionStatus::DISPUTED)

                                    <span class="text-xs text-red-700 font-medium">
                                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                                        Transaksi dalam sengketa.
                                    </span>

                                @else

                                    <span class="text-xs text-gray-400">-</span>

                                @endif

                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-handshake text-4xl mb-3 text-gray-300"></i>
                                <p>Belum ada transaksi yang ditugaskan kepada Anda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($transactions->hasPages())
        <div class="mt-4">
            {{ $transactions->links() }}
        </div>
    @endif
@endsection
