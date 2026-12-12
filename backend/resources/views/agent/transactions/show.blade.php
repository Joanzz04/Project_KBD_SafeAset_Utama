
@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto p-6">

    <div class="mb-6">
        <a href="{{ route('agent.transactions') }}"
           class="text-blue-600 hover:underline">
            &larr; Kembali ke transaksi
        </a>

        <h1 class="text-2xl font-bold mt-3">
            Pemeriksaan Dokumen Transaksi
        </h1>

        <p class="text-gray-500">
            Transaksi #{{ $transaction->id }}
        </p>
    </div>

    @if(session('success'))
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="bg-white shadow rounded-lg p-5 mb-6">
        <h2 class="font-semibold text-lg mb-3">Informasi Transaksi</h2>

        <p><strong>Properti:</strong>
            {{ $transaction->property->title ?? '-' }}
        </p>

        <p><strong>Pembeli:</strong>
            {{ $transaction->buyer->username ?? '-' }}
        </p>

        <p><strong>Penjual:</strong>
            {{ $transaction->seller->username ?? '-' }}
        </p>

        <p><strong>Harga:</strong>
            Rp{{ number_format((float) $transaction->agreed_price, 0, ',', '.') }}
        </p>

        <p><strong>Status:</strong>
            {{ $transaction->status->value }}
        </p>
    </div>

    <div class="bg-white shadow rounded-lg p-5">
        <h2 class="font-semibold text-lg mb-4">Dokumen Penjual</h2>

        @forelse($transaction->documents as $doc)
            <div class="border rounded-lg p-4 mb-4">

                <p><strong>Jenis:</strong> {{ $doc->type->value }}</p>

                <p><strong>Status:</strong> {{ $doc->status->value }}</p>

                <a href="{{ route('docs.download', $doc) }}"
                   class="text-blue-600 hover:underline">
                    Lihat / Download Dokumen
                </a>

                @if($doc->notes)
                    <p class="mt-2 text-sm text-gray-600">
                        Catatan: {{ $doc->notes }}
                    </p>
                @endif

                @if($transaction->status === \App\Enums\TransactionStatus::ESCROW_FUNDED)
                    <form method="POST"
                          action="{{ route('agent.docs.update', $doc) }}"
                          class="mt-4 space-y-3">

                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block font-medium mb-1">
                                Hasil Pemeriksaan
                            </label>

                            <select name="status"
                                    required
                                    class="border rounded w-full p-2">
                                <option value="">Pilih hasil</option>
                                <option value="VERIFIED">Terverifikasi</option>
                                <option value="REJECTED">Ditolak</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-medium mb-1">
                                Catatan Pemeriksaan
                            </label>

                            <textarea name="notes"
                                      maxlength="500"
                                      class="border rounded w-full p-2"
                                      placeholder="Alasan jika dokumen ditolak..."></textarea>
                        </div>

                        <button type="submit"
                                class="bg-blue-600 text-white px-4 py-2 rounded">
                            Simpan Pemeriksaan
                        </button>
                    </form>
                @endif

            </div>
        @empty
            <p class="text-gray-500">
                Belum ada dokumen yang diunggah penjual.
            </p>
        @endforelse
    </div>

    @if($transaction->status === \App\Enums\TransactionStatus::ESCROW_FUNDED)
        <form method="POST"
              action="{{ route('agent.tx.finalize', $transaction) }}"
              class="mt-6"
              onsubmit="return confirm('Selesaikan pemeriksaan dokumen transaksi ini?')">

            @csrf

            <button type="submit"
                    class="bg-green-600 text-white px-5 py-3 rounded">
                Selesaikan Verifikasi Dokumen
            </button>
        </form>
    @endif

    @if($transaction->status === \App\Enums\TransactionStatus::IN_VERIFICATION)
        <div class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4">
            <p class="font-semibold text-amber-900">Verifikasi dokumen telah selesai.</p>
            <p class="mt-1 text-sm text-amber-800">Periksa kembali transaksi, lalu cairkan escrow untuk menyelesaikan transaksi.</p>
            <form method="POST"
                  action="{{ route('agent.tx.release', $transaction) }}"
                  class="mt-4"
                  onsubmit="return confirm('Cairkan escrow dan selesaikan transaksi ini? Tindakan ini tidak dapat dibatalkan.')">
                @csrf
                <button type="submit" class="rounded bg-green-700 px-5 py-3 font-semibold text-white hover:bg-green-800">
                    Cairkan Escrow &amp; Selesaikan Transaksi
                </button>
            </form>
        </div>
    @elseif($transaction->status === \App\Enums\TransactionStatus::COMPLETED)
        <div class="mt-6 rounded-lg border border-green-200 bg-green-50 p-4 text-green-800">
            Dana escrow telah dicairkan dan transaksi sudah selesai.
        </div>
    @endif

</div>
@endsection
