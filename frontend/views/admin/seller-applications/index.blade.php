<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Verifikasi Seller</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy { background-color: #1e293b; }
        .bg-navy-dark { background-color: #0f172a; }
        .bg-gold { background-color: #9a6b4c; }
        .bg-gold:hover { background-color: #82583d; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen flex flex-col">

<!-- NAVBAR -->
<nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
    <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
    </a>
    <div class="flex items-center space-x-6 text-sm">
        <a href="{{ route('admin.dashboard') }}" class="text-gray-300 hover:text-white transition">Dashboard</a>
        <a href="{{ route('admin.account-requests.index') }}" class="text-gray-300 hover:text-white transition">Pengajuan Akun</a>
        <a href="{{ route('admin.password-resets.index') }}" class="text-gray-300 hover:text-white transition">Permintaan Reset</a>
        <a href="{{ route('admin.users.index') }}" class="text-gray-300 hover:text-white transition">Daftar Akun</a>
        <a href="{{ route('admin.audit.log') }}" class="text-gray-300 hover:text-white transition">Audit Log</a>
        <a href="{{ route('admin.agents.index') }}" class="text-gray-300 hover:text-white transition">Kelola Agent</a>
        <a href="{{ route('admin.properties') }}" class="text-gray-300 hover:text-white transition">Verifikasi Properti</a>
        <a href="{{ route('admin.seller-applications.index') }}" class="text-white border-b-2 border-[#b58360] pb-1">Verifikasi Seller</a>
        <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil Saya</a>
        <span class="text-xs bg-[#b58360] text-white px-2 py-1 rounded uppercase tracking-wide">Admin</span>
        @include('partials.notification-bell')
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
        </form>
    </div>
</nav>

<main class="max-w-7xl w-full mx-auto px-6 py-8 flex-1">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Verifikasi Pengajuan Seller</h1>
            <p class="text-gray-500 text-sm">Periksa identitas KTP dan kesesuaian rekening sebelum mengaktifkan akses Penjual.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-600 hover:text-navy-dark mt-3 sm:mt-0 inline-flex items-center">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Kembali ke Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 px-4 rounded mb-4 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="bg-red-600 text-white text-center py-2.5 px-4 rounded mb-4 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    <!-- RINGKASAN STATUS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <a href="{{ route('admin.seller-applications.index', ['status' => 'PENDING']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-amber-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Menunggu Review</p>
            <p class="text-3xl font-bold text-amber-600 mt-1">{{ $stats['pending'] }}</p>
        </a>
        <a href="{{ route('admin.seller-applications.index', ['status' => 'APPROVED']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-green-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Disetujui</p>
            <p class="text-3xl font-bold text-green-600 mt-1">{{ $stats['approved'] }}</p>
        </a>
        <a href="{{ route('admin.seller-applications.index', ['status' => 'REJECTED']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-red-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ditolak</p>
            <p class="text-3xl font-bold text-red-600 mt-1">{{ $stats['rejected'] }}</p>
        </a>
    </div>

    <!-- TAB FILTER STATUS -->
    @php
        $tabs = [
            'ALL'      => 'Semua',
            'PENDING'  => 'Menunggu Review',
            'APPROVED' => 'Disetujui',
            'REJECTED' => 'Ditolak',
        ];
    @endphp
    <div class="flex flex-wrap gap-2 mb-6">
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.seller-applications.index', ['status' => $key]) }}"
               class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $status === $key ? 'bg-[#9a6b4c] text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- TABEL PENGAJUAN -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($applications->isEmpty())
            <div class="p-12 text-center">
                <i class="fa-solid fa-folder-open text-5xl text-gray-300 mb-4"></i>
                <p class="text-gray-600 text-base font-medium">Belum ada pengajuan dengan status {{ $tabs[$status] ?? $status }}.</p>
                <p class="text-gray-400 text-sm mt-1">Pengajuan baru dari Pembeli akan tampil di sini untuk diperiksa.</p>
            </div>
        @else
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-navy-dark">Daftar Pengajuan</h2>
                <span class="text-sm text-gray-500">Total: {{ $applications->total() }} pengajuan</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 text-gray-500">
                        <tr>
                            <th class="px-6 py-3 font-semibold">ID</th>
                            <th class="px-6 py-3 font-semibold">Pemohon</th>
                            <th class="px-6 py-3 font-semibold">Status</th>
                            <th class="px-6 py-3 font-semibold whitespace-nowrap">Diajukan Pada</th>
                            <th class="px-6 py-3 font-semibold whitespace-nowrap">Direview Pada</th>
                            <th class="px-6 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($applications as $app)
                            <tr class="border-b border-gray-100 hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-mono text-xs text-gray-500">#{{ $app->id }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-navy-dark">{{ $app->user?->username ?? 'User #' . $app->user_id }}</p>
                                    <p class="text-xs text-gray-500">{{ $app->user?->email ?? '-' }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    @if($app->status === 'PENDING')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold bg-amber-100 text-amber-800">
                                            <i class="fa-solid fa-hourglass-half mr-1"></i> PENDING
                                        </span>
                                    @elseif($app->status === 'APPROVED')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold bg-green-100 text-green-700">
                                            <i class="fa-solid fa-circle-check mr-1"></i> APPROVED
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold bg-red-100 text-red-700">
                                            <i class="fa-solid fa-circle-xmark mr-1"></i> REJECTED
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $app->created_at ? $app->created_at->locale('id')->translatedFormat('d F Y H:i').' WIB' : '-' }}</td>
                                <td class="px-6 py-4 text-gray-500 whitespace-nowrap">{{ $app->reviewed_at ? $app->reviewed_at->locale('id')->translatedFormat('d F Y H:i').' WIB' : '-' }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('admin.seller-applications.show', $app) }}"
                                       class="inline-flex items-center bg-[#9a6b4c] hover:bg-[#82583d] text-white text-xs font-semibold px-3.5 py-2 rounded transition">
                                        <i class="fa-solid fa-magnifying-glass mr-1.5"></i>
                                        {{ $app->isPending() ? 'Periksa' : 'Detail' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($applications->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $applications->links() }}
                </div>
            @endif
        @endif
    </div>
</main>

<footer class="bg-navy-dark text-gray-400 text-xs py-6 mt-10 border-t border-gray-700">
    <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between">
        <p><i class="fa-solid fa-shield-alt mr-1"></i> SafeAsset Protocol — Verifikasi Penjual</p>
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
