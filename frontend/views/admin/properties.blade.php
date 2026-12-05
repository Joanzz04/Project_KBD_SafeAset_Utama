<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Verifikasi Properti</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy-dark { background-color: #0f172a; }
        .bg-gold { background-color: #9a6b4c; }
        .bg-gold:hover { background-color: #82583d; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

<nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
    <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
    </a>
    <div class="flex items-center space-x-6 text-sm">
        <a href="{{ route('admin.dashboard') }}" class="text-gray-300 hover:text-white transition">Dashboard</a>
        <a href="{{ route('admin.users.index') }}" class="text-gray-300 hover:text-white transition">Daftar Akun</a>
        <a href="{{ route('admin.audit.log') }}" class="text-gray-300 hover:text-white transition">Audit Log</a>
        <a href="{{ route('admin.agents.index') }}" class="text-gray-300 hover:text-white transition">Kelola Agent</a>
        <a href="{{ route('admin.properties') }}" class="text-white border-b-2 border-[#b58360] pb-1">Verifikasi Properti</a>
        <a href="{{ route('admin.seller-applications.index') }}" class="text-gray-300 hover:text-white transition">Verifikasi Seller</a>
        <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil Saya</a>
        <span class="text-xs bg-[#b58360] text-white px-2 py-1 rounded uppercase tracking-wide">Admin</span>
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
            <h1 class="text-2xl font-bold text-navy-dark">Verifikasi Properti</h1>
            <p class="text-gray-500 text-sm">Periksa sertifikat sebelum menyetujui listing agar tayang di beranda.</p>
        </div>
        <span class="text-sm text-gray-500">
            <i class="fa-solid fa-clock mr-1"></i> {{ now()->locale('id')->translatedFormat('d F Y H:i:s') }} WIB
        </span>
    </div>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="bg-red-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Menunggu</span>
            <p class="text-3xl font-bold text-amber-600 mt-2">{{ number_format($stats['pending']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Tayang</span>
            <p class="text-3xl font-bold text-emerald-600 mt-2">{{ number_format($stats['available']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Ditolak</span>
            <p class="text-3xl font-bold text-red-600 mt-2">{{ number_format($stats['removed']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total</span>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($stats['total']) }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($properties->isEmpty())
            <div class="p-12 text-center text-gray-500 text-sm">
                <i class="fa-solid fa-house-circle-check text-4xl text-gray-300 mb-3 block"></i>
                Belum ada listing properti.
            </div>
        @else
            @php
                $statusLabels = [
                    'PENDING_REVIEW' => 'Menunggu Verifikasi',
                    'AVAILABLE' => 'Tayang',
                    'RESERVED' => 'Dipesan',
                    'SOLD' => 'Terjual',
                    'REMOVED' => 'Ditolak',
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
                            <th class="text-left px-5 py-3">Seller</th>
                            <th class="text-left px-5 py-3">Harga</th>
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
                                    <p class="text-xs text-gray-400 mt-1">
                                        #{{ $property->id }} · {{ $property->district }}, {{ $property->city }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-gray-600">
                                    {{ $property->seller?->username ?? '—' }}
                                    <p class="text-xs text-gray-400">ID {{ $property->seller_id }}</p>
                                </td>
                                <td class="px-5 py-4 font-semibold text-navy-dark whitespace-nowrap">
                                    Rp {{ number_format((float) $property->price, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-500 whitespace-nowrap">
                                    {{ $property->created_at?->locale('id')->translatedFormat('d F Y H:i') }} WIB
                                </td>
                                <td class="px-5 py-4">
                                    <span class="text-[11px] font-bold px-2.5 py-1 rounded {{ $statusClasses[$property->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $statusLabels[$property->status] ?? $property->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 min-w-[260px]">
                                    <a href="{{ route('properties.show', $property) }}" class="text-xs font-semibold text-[#9a6b4c] hover:underline">Detail</a>
                                    @if($property->certificate)
                                        <a href="{{ route('properties.certificate', $property) }}" class="text-xs font-semibold text-gray-600 hover:underline ml-3">Sertifikat</a>
                                    @endif

                                    @if($property->status === 'PENDING_REVIEW')
                                        <div class="mt-3 space-y-2">
                                            <form action="{{ route('admin.properties.approve', $property) }}" method="POST"
                                                  onsubmit="return confirm('Setujui properti ini dan tayangkan?')">
                                                @csrf
                                                <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white text-xs font-semibold py-1.5 rounded transition">
                                                    <i class="fa-solid fa-check mr-1"></i> Setujui
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.properties.reject', $property) }}" method="POST"
                                                  onsubmit="return confirm('Tolak properti ini?')">
                                                @csrf
                                                <input type="text" name="review_note" maxlength="500" required
                                                       placeholder="Alasan penolakan..."
                                                       class="w-full border border-gray-300 rounded px-2 py-1.5 text-xs mb-1 focus:outline-none focus:ring-2 focus:ring-red-300">
                                                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white text-xs font-semibold py-1.5 rounded transition">
                                                    <i class="fa-solid fa-xmark mr-1"></i> Tolak
                                                </button>
                                            </form>
                                        </div>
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
        <p><i class="fa-solid fa-shield-alt mr-1"></i> SafeAsset Protocol — Admin Console</p>
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
