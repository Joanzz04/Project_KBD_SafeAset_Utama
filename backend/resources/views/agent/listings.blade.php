@extends('layouts.app')

@section('title', 'Validasi Listing')

@section('content')
    <h1 class="text-2xl font-bold text-navy-dark mb-6">Antrean Validasi Listing</h1>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-100 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Properti</th>
                        <th class="px-4 py-3 font-semibold">Harga</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($properties as $p)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <p class="font-bold text-navy-dark">{{ $p->title }}</p>
                            <p class="text-xs text-gray-500">{{ $p->city }} - {{ $p->district }}</p>
                        </td>
                        <td class="px-4 py-3 font-medium">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('agent.listings.approve', $p->id) }}" class="inline-block mb-1">
                                @csrf
                                <button class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs">Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('agent.listings.reject', $p->id) }}" class="inline-block">
                                @csrf
                                <input type="hidden" name="reason" value="Ditolak oleh Agent">
                                <button class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-xs">Tolak</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                            <i class="fa-solid fa-inbox text-4xl mb-3 text-gray-300"></i>
                            <p>Belum ada properti yang menunggu validasi.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection