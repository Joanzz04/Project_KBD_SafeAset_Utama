@extends('layouts.app')
@section('title', 'Upload Dokumen — Transaksi #' . $transaction->id)

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Upload Dokumen</h1>
            <p class="text-sm text-gray-500 mt-1">
                Transaksi #{{ $transaction->id }} — {{ $transaction->property?->title ?? '-' }}
            </p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-{{ $transaction->status->color() }}-100 text-{{ $transaction->status->color() }}-800">
            {{ $transaction->status->label() }}
        </span>
    </div>

    {{-- Info Transaksi --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-gray-500">Properti</dt>
                <dd class="font-semibold text-gray-900 mt-1">{{ $transaction->property?->title ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Harga Sepakat</dt>
                <dd class="font-semibold text-blue-600 mt-1">Rp {{ number_format($transaction->agreed_price, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Agen</dt>
                <dd class="mt-1">{{ $transaction->agent?->username ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Status</dt>
                <dd class="mt-1">{{ $transaction->status->label() }}</dd>
            </div>
        </dl>
    </div>

    {{-- Form Upload --}}
    @if($transaction->status === \App\Enums\TransactionStatus::ESCROW_FUNDED)
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h2 class="font-semibold text-gray-900">Upload Dokumen Baru</h2>
            </div>
            <form method="POST"
                  action="{{ route('seller.docs.store', $transaction) }}"
                  enctype="multipart/form-data"
                  class="p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Dokumen <span class="text-red-500">*</span></label>
                        <select name="type" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm" required>
                            <option value="">-- Pilih --</option>
                            @foreach($availableTypes as $type)
                                <option value="{{ $type->value }}" @selected(old('type') === $type->value)>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">File <span class="text-red-500">*</span></label>
                        <input type="file" name="file"
                               class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                               accept=".pdf,.jpg,.jpeg,.png" required>
                        <p class="text-xs text-gray-500 mt-1">PDF/JPG/PNG, maks 10 MB</p>
                        @error('file') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                        Upload Dokumen
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Daftar Dokumen --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900">Dokumen Terunggah</h2>
            <span class="text-xs bg-gray-200 text-gray-700 px-2 py-0.5 rounded-full">{{ $transaction->documents->count() }}</span>
        </div>
        @if($transaction->documents->isEmpty())
            <div class="p-8 text-center text-gray-500 text-sm">
                Belum ada dokumen yang diupload.
            </div>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($transaction->documents as $doc)
                    <div class="px-6 py-4 flex flex-wrap items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 text-sm">{{ $doc->type->label() }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $doc->created_at?->format('d M Y H:i') }}</p>
                            @if($doc->notes)
                                <p class="text-xs text-gray-400 mt-1">{{ $doc->notes }}</p>
                            @endif
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium
                            @if($doc->status->isVerified()) bg-green-100 text-green-800
                            @elseif($doc->status->isPending()) bg-amber-100 text-amber-800
                            @else bg-red-100 text-red-800 @endif">
                            {{ $doc->status->label() }}
                        </span>
                        <a href="{{ route('docs.download', $doc) }}"
                           class="text-blue-600 hover:underline text-sm font-medium">
                            Lihat
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection