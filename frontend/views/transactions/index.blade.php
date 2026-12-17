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
<body class="flex min-h-screen flex-col justify-between bg-gray-100 font-sans text-gray-800">

    @include('partials.main-nav')

    @if(session('success'))
        <div class="bg-green-600 py-2.5 text-center text-sm font-medium text-white">{{ session('success') }}</div>
    @endif
    @if(session('error') || session('info') || $errors->any())
        <div class="bg-red-600 py-2.5 text-center text-sm font-medium text-white">
            {{ session('error') ?: (session('info') ?: $errors->first()) }}
        </div>
    @endif

    @php
        $trxBadge = [
            'AWAITING_ESCROW' => ['Menunggu Pembayaran Escrow', 'bg-amber-100 text-amber-800'],
            'ESCROW_FUNDED' => ['Dana Escrow Masuk', 'bg-blue-100 text-blue-800'],
            'IN_VERIFICATION' => ['Dalam Verifikasi Agent', 'bg-indigo-100 text-indigo-800'],
            'COMPLETED' => ['Selesai', 'bg-green-100 text-green-800'],
            'CANCELLED' => ['Dibatalkan', 'bg-gray-100 text-gray-700'],
            'DISPUTED' => ['Sengketa', 'bg-red-100 text-red-800'],
        ];
    @endphp

    <main class="mx-auto w-full max-w-4xl px-6 py-10">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-md">
            <div class="bg-navy p-6 text-white">
                <h1 class="text-xl font-bold">Daftar Transaksi</h1>
                <p class="mt-1 text-sm text-gray-300">Transaksi yang dimulai setelah penawaran diterima.</p>
            </div>

            <div>
                @forelse($transactions as $t)
                    @php
                        $statusValue = $t->status instanceof \App\Enums\TransactionStatus
                            ? $t->status->value
                            : (string) $t->status;
                        $badge = $trxBadge[$statusValue] ?? [$statusValue, 'bg-gray-100 text-gray-700'];
                        $isBuyer = (int) $t->buyer_id === (int) auth()->id();
                        $isSeller = (int) $t->seller_id === (int) auth()->id();
                    @endphp

                    <div class="flex flex-col gap-4 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-gray-900">{{ $t->property?->title ?? 'Listing' }}</p>
                            <p class="mt-1 text-xs text-gray-500">
                                Anda sebagai <b>{{ $isBuyer ? 'Pembeli' : 'Penjual' }}</b>
                                &middot;
                                {{ $isBuyer ? 'Penjual' : 'Pembeli' }}:
                                {{ $isBuyer ? ($t->seller?->username ?? '-') : ($t->buyer?->username ?? '-') }}
                                &middot; Agent: {{ $t->agent?->username ?? '-' }}
                            </p>
                            <p class="mt-1 text-sm">
                                Nilai transaksi:
                                <b class="text-[#9a6b4c]">Rp {{ number_format((float) $t->agreed_price, 0, ',', '.') }}</b>
                            </p>
                            <p class="mt-0.5 text-[11px] text-gray-400">
                                Dimulai {{ $t->created_at?->locale('id')->diffForHumans() ?? '-' }}
                            </p>

                            @if($isBuyer && $statusValue === 'COMPLETED')
                                <div class="mt-3 rounded-lg border border-green-100 bg-green-50 p-3">
                                    <p class="mb-2 text-xs font-semibold text-green-900">Dokumen properti yang sudah diverifikasi</p>
                                    @php
                                        $buyerDocs = $t->documents->filter(fn ($doc) =>
                                            $doc->status === \App\Enums\DocumentStatus::VERIFIED
                                            && in_array($doc->type, [
                                                \App\Enums\DocumentType::SERTIFIKAT,
                                                \App\Enums\DocumentType::LAINNYA,
                                            ], true)
                                        );
                                    @endphp
                                    @forelse($buyerDocs as $doc)
                                        <a href="{{ route('docs.download', $doc) }}"
                                           class="mr-3 inline-flex items-center text-xs font-semibold text-green-800 underline hover:text-green-950">
                                            <i class="fa-solid fa-file-arrow-down mr-1"></i>
                                            {{ $doc->type->label() }}
                                        </a>
                                    @empty
                                        <p class="text-xs text-green-800">Belum ada dokumen properti yang tersedia untuk diunduh.</p>
                                    @endforelse
                                </div>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-col items-start gap-2 sm:items-end">
                            <span class="rounded px-2.5 py-1 text-xs font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>

                            @if($isBuyer)
                                @if($statusValue === 'AWAITING_ESCROW')
                                    @if($t->agent?->phone)
                                        @php
                                            $agentPhone = preg_replace('/\D+/', '', (string) $t->agent->phone);
                                            $waNumber = str_starts_with($agentPhone, '0')
                                                ? '62' . substr($agentPhone, 1)
                                                : $agentPhone;
                                            $pesan = "Halo Agent {$t->agent->username}, saya Buyer " . auth()->user()->username
                                                . " ingin konfirmasi pembayaran untuk Transaksi #{$t->id}.";
                                        @endphp
                                        <a href="{{ 'https://wa.me/' . $waNumber . '?text=' . urlencode($pesan) }}"
                                           target="_blank" rel="noopener noreferrer"
                                           class="rounded bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700">
                                            <i class="fa-brands fa-whatsapp mr-1"></i> Hubungi Agent
                                        </a>
                                    @endif
                                    <form action="{{ route('transactions.pay', $t) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rounded bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                            Instruksi Pembayaran
                                        </button>
                                    </form>
                                @elseif($statusValue === 'ESCROW_FUNDED')
                                    <span class="text-xs text-blue-700">Dana sudah masuk escrow.</span>
                                @elseif($statusValue === 'IN_VERIFICATION')
                                    <span class="text-xs text-indigo-700">Agent sedang memeriksa dokumen.</span>
                                @elseif($statusValue === 'COMPLETED')
                                    <span class="text-xs font-medium text-green-700">Transaksi selesai.</span>
                                @endif

                            @elseif($isSeller)
                                @if(in_array($statusValue, ['ESCROW_FUNDED', 'IN_VERIFICATION', 'COMPLETED'], true))
                                    <a href="{{ route('seller.tx.show', $t) }}"
                                       class="rounded bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                        {{ $statusValue === 'ESCROW_FUNDED' ? 'Upload Dokumen' : 'Lihat Dokumen' }}
                                    </a>
                                @elseif($statusValue === 'AWAITING_ESCROW')
                                    <span class="text-xs text-amber-700">Menunggu pembayaran Buyer.</span>
                                @endif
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

    <footer class="mt-auto w-full border-t border-gray-700 bg-[#0f172a] py-6 text-xs text-gray-400">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 sm:flex-row sm:px-8">
            <p><i class="fa-solid fa-shield-alt mr-2 text-gray-500"></i>SafeAsset Protocol</p>
            <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>