@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">
            Riwayat Transaksi
        </h1>
        <p class="text-sm text-gray-500 mt-1">
            Daftar transaksi yang telah selesai.
        </p>
    </div>

    {{-- Notifikasi --}}
    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 text-sm font-medium mb-4 rounded">
            {{ session('success') }}
        </div>
    @endif

    {{-- Pencarian --}}
    <form method="GET"
          action="{{ route('admin.tx.index') }}"
          class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6">

        <div class="flex flex-col md:flex-row gap-3">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari ID transaksi / judul properti"
                class="flex-1 rounded-lg border-gray-300 shadow-sm text-sm px-3 py-2">

            <button
                type="submit"
                class="bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 px-5 py-2">
                Cari
            </button>

            <a href="{{ route('admin.tx.index') }}"
               class="text-center border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50 px-5 py-2">
                Reset
            </a>
        </div>
    </form>

    {{-- Tabel --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

        @if($transactions->isEmpty())

            <div class="p-8 text-center text-gray-500 text-sm">
                Belum ada riwayat transaksi yang selesai.
            </div>

        @else

            <div class="overflow-x-auto">
                <table class="w-full text-sm">

                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-6 py-3 text-left font-medium">ID</th>
                            <th class="px-6 py-3 text-left font-medium">Properti</th>
                            <th class="px-6 py-3 text-left font-medium">Pembeli</th>
                            <th class="px-6 py-3 text-left font-medium">Penjual</th>
                            <th class="px-6 py-3 text-left font-medium">Agent</th>
                            <th class="px-6 py-3 text-right font-medium">Nilai</th>
                            <th class="px-6 py-3 text-left font-medium">Status</th>
                            <th class="px-6 py-3 text-left font-medium">Tanggal Selesai</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">

                        @foreach($transactions as $t)
                            <tr class="hover:bg-gray-50">

                                <td class="px-6 py-4 font-semibold text-gray-900">
                                    #{{ $t->id }}
                                </td>

                                <td class="px-6 py-4">
                                    {{ $t->property?->title ?? '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    {{ $t->buyer?->username ?? '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    {{ $t->seller?->username ?? '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    {{ $t->agent?->username ?? '-' }}
                                </td>

                                <td class="px-6 py-4 text-right font-semibold whitespace-nowrap">
                                    Rp {{ number_format((float) $t->agreed_price, 0, ',', '.') }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        Selesai
                                    </span>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    {{ $t->completed_at?->format('d M Y') ?? '-' }}
                                </td>

                            </tr>
                        @endforeach

                    </tbody>
                </table>
            </div>

        @endif
    </div>

    <div class="mt-4">
        {{ $transactions->links() }}
    </div>

</div>
@endsection
