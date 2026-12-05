<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Listing Properti Saya</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy { background-color: #1e293b; }
        .bg-navy-dark { background-color: #0f172a; }
        .bg-gold { background-color: #9a6b4c; }
        .bg-gold:hover { background-color: #82583d; }
        .text-gold { color: #b58360; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

<nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
    <a href="{{ route('home') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
    </a>
    <div class="flex items-center space-x-6 text-sm">
        <a href="{{ route('home') }}" class="text-gray-300 hover:text-white transition">Beranda</a>
        <a href="{{ route('properties.index') }}" class="text-white border-b-2 border-[#b58360] pb-1">Listing Saya</a>
        <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil</a>
        @include('partials.notification-bell')
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
        </form>
    </div>
</nav>

<main class="max-w-7xl mx-auto px-6 py-8">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-3">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Listing Properti Saya</h1>
            <p class="text-gray-500 text-sm">Kelola properti yang Anda daftarkan. Listing tayang setelah diverifikasi admin.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-sm text-gray-500">
                <i class="fa-solid fa-clock mr-1"></i> {{ now()->locale('id')->translatedFormat('d F Y H:i:s') }} WIB
            </span>
            <a href="{{ route('properties.create') }}" class="bg-gold text-white text-sm font-semibold px-4 py-2.5 rounded transition">
                <i class="fa-solid fa-plus mr-1"></i> Tambah Properti
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="bg-red-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total</span>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($stats['total']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Menunggu Verifikasi</span>
            <p class="text-3xl font-bold text-amber-600 mt-2">{{ number_format($stats['pending']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Tayang</span>
            <p class="text-3xl font-bold text-emerald-600 mt-2">{{ number_format($stats['available']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Terjual</span>
            <p class="text-3xl font-bold text-blue-600 mt-2">{{ number_format($stats['sold']) }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($properties->isEmpty())
            <div class="p-12 text-center">
                <i class="fa-solid fa-house-circle-check text-4xl text-gray-300 mb-3 block"></i>
                <h2 class="text-lg font-semibold text-gray-700 mb-1">Belum ada listing</h2>
                <p class="text-sm text-gray-500 mb-5">Daftarkan properti pertama Anda. Sertifikat akan diverifikasi admin sebelum tayang.</p>
                <a href="{{ route('properties.create') }}" class="inline-block bg-gold text-white text-sm font-semibold px-5 py-2.5 rounded transition">
                    + Tambah Properti
                </a>
            </div>
        @else
            @php
                $statusLabels = [
                    'PENDING_REVIEW' => 'Menunggu Verifikasi',
                    'AVAILABLE' => 'Tayang',
                    'RESERVED' => 'Dipesan',
                    'SOLD' => 'Terjual',
                    'REMOVED' => 'Ditolak / Dihapus',
                ];
                $statusClasses = [
                    'PENDING_REVIEW' => 'bg-amber-100 text-amber-800',
                    'AVAILABLE' => 'bg-green-100 text-green-800',
                    'RESERVED' => 'bg-blue-100 text-blue-800',
                    'SOLD' => 'bg-indigo-100 text-indigo-800',
                    'REMOVED' => 'bg-red-100 text-red-800',
                ];
            @endphp

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[11px] tracking-wide">
                        <tr>
                            <th class="text-left px-5 py-3">Properti</th>
                            <th class="text-left px-5 py-3">Harga</th>
                            <th class="text-left px-5 py-3">Lokasi</th>
                            <th class="text-left px-5 py-3">Diajukan</th>
                            <th class="text-left px-5 py-3">Status</th>
                            <th class="text-left px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($properties as $property)
                            <tr class="align-top">
                                <td class="px-5 py-4">
                                    <a href="{{ route('properties.show', $property) }}" class="font-semibold text-navy-dark hover:text-[#9a6b4c]">
                                        {{ $property->title }}
                                    </a>
                                    <p class="text-xs text-gray-400 mt-1">ID: {{ $property->id }}</p>
                                </td>
                                <td class="px-5 py-4 font-semibold text-navy-dark whitespace-nowrap">
                                    Rp {{ number_format((float) $property->price, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-gray-600">
                                    {{ $property->district }}, {{ $property->city }}
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-500 whitespace-nowrap">
                                    {{ $property->created_at?->locale('id')->translatedFormat('d F Y H:i') }} WIB
                                </td>
                                <td class="px-5 py-4">
                                    <span class="text-[11px] font-bold px-2.5 py-1 rounded {{ $statusClasses[$property->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $statusLabels[$property->status] ?? $property->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <a href="{{ route('properties.show', $property) }}" class="text-xs font-semibold text-[#9a6b4c] hover:underline mr-3">Detail</a>
                                    @if($property->certificate)
                                        <a href="{{ route('properties.certificate', $property) }}" class="text-xs font-semibold text-gray-600 hover:underline">Sertifikat</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 border-t border-gray-100">
                {{ $properties->links() }}
            </div>
        @endif
    </div>
</main>

<footer class="bg-navy-dark text-gray-400 text-xs py-6 mt-10 border-t border-gray-700">
    <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between">
        <p><i class="fa-solid fa-shield-alt mr-1"></i> SafeAsset Protocol — Seller Console</p>
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
