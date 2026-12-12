@extends('layouts.app')

@section('title', 'Transaksi Saya')

@section('content')
    <h1 class="text-2xl font-bold text-navy-dark mb-6">
        Transaksi Saya
    </h1>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 text-sm font-medium mb-4 rounded">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error') || session('info') || $errors->any())
        <div class="bg-{{ session('error') ? 'red' : 'blue' }}-600 text-white text-center py-2.5 text-sm font-medium mb-4 rounded">
            {{ session('error') ?: (session('info') ?: $errors->first()) }}
        </div>
    @endif

    @php
        $user = auth()->user();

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
                        <th class="px-4 py-3 font-semibold">Nilai Transaksi</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($transactions as $t)
                        @php
                            $status = $t->status;
                            $statusValue = $status instanceof \App\Enums\TransactionStatus
                                ? $status->value
                                : $status;

                            $badge = $trxBadge[$statusValue]
                                ?? [$statusValue, 'bg-gray-100 text-gray-700'];

                            $isBuyer = (int) $t->buyer_id === (int) $user->id;
                            $isSeller = (int) $t->seller_id === (int) $user->id;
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

                            <td class="px-4 py-3 font-medium whitespace-nowrap">
                                Rp {{ number_format((float) $t->agreed_price, 0, ',', '.') }}
                            </td>

                            <td class="px-4 py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded {{ $badge[1] }}">
                                    {{ $badge[0] }}
                                </span>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">

                                {{-- Aksi Buyer --}}
                                @if($isBuyer)

                                    @if($statusValue === 'AWAITING_ESCROW')
                                        <form action="{{ route('transactions.pay', $t) }}"
                                              method="POST">
                                            @csrf
                                            <button type="submit"
                                                class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded">
                                                Instruksi Pembayaran
                                            </button>
                                        </form>

                                    @elseif($statusValue === 'ESCROW_FUNDED')
                                        <span class="text-xs text-blue-700 font-medium">
                                            Dana sudah masuk escrow.
                                        </span>

                                    @elseif($statusValue === 'IN_VERIFICATION')
                                        <span class="text-xs text-indigo-700 font-medium">
                                            Agent sedang menyelesaikan verifikasi.
                                        </span>

                                    @elseif($statusValue === 'COMPLETED')
                                        <div class="flex flex-col gap-2">
                                            <span class="text-xs text-green-700 font-medium">
                                                Transaksi selesai.
                                            </span>

                                            @php
                                                $buyerDocuments = $t->documents->filter(function ($doc) {
                                                    return $doc->status === \App\Enums\DocumentStatus::VERIFIED
                                                        && in_array($doc->type, [
                                                            \App\Enums\DocumentType::SERTIFIKAT,
                                                            \App\Enums\DocumentType::LAINNYA,
                                                        ], true);
                                                });
                                            @endphp

                                            @forelse($buyerDocuments as $doc)
                                                <a href="{{ route('docs.download', $doc) }}"
                                                class="inline-block bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5 rounded">
                                                    Download {{ $doc->type->value }}
                                                </a>
                                            @empty
                                                <span class="text-xs text-gray-500">
                                                    Belum ada dokumen properti yang tersedia.
                                                </span>
                                            @endforelse
                                        </div>

                                    @elseif($statusValue === 'CANCELLED')
                                        <span class="text-xs text-gray-500">
                                            Transaksi dibatalkan.
                                        </span>

                                    @elseif($statusValue === 'DISPUTED')
                                        <span class="text-xs text-red-700 font-medium">
                                            Transaksi dalam sengketa.
                                        </span>
                                    @endif

                                {{-- Aksi Seller --}}
                                @elseif($isSeller)

                                    @if($statusValue === 'AWAITING_ESCROW')
                                        <span class="text-xs text-amber-700 font-medium">
                                            Menunggu pembayaran Buyer.
                                        </span>

                                    @elseif($statusValue === 'ESCROW_FUNDED')
                                        <a href="{{ route('seller.tx.show', $t) }}"
                                           class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded inline-block">
                                            Upload Dokumen
                                        </a>

                                    @elseif($statusValue === 'IN_VERIFICATION')
                                        <a href="{{ route('seller.tx.show', $t) }}"
                                           class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3 py-1.5 rounded inline-block">
                                            Lihat Dokumen
                                        </a>

                                    @elseif($statusValue === 'COMPLETED')
                                        <a href="{{ route('seller.tx.show', $t) }}"
                                           class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5 rounded inline-block">
                                            Lihat Transaksi
                                        </a>

                                    @elseif($statusValue === 'CANCELLED')
                                        <span class="text-xs text-gray-500">
                                            Transaksi dibatalkan.
                                        </span>

                                    @elseif($statusValue === 'DISPUTED')
                                        <span class="text-xs text-red-700 font-medium">
                                            Transaksi dalam sengketa.
                                        </span>
                                    @endif

                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                <i class="fa-solid fa-handshake text-4xl mb-3 text-gray-300"></i>
                                <p>Belum ada transaksi.</p>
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
