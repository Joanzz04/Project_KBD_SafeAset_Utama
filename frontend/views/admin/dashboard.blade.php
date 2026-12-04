<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Dashboard Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy { background-color: #1e293b; }
        .bg-navy-dark { background-color: #0f172a; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

<!-- NAVBAR -->
<nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
    <a href="{{ route('home') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
    </a>
    <div class="flex items-center space-x-6 text-sm">
        <a href="{{ route('home') }}" class="text-gray-300 hover:text-white transition">Beranda</a>
        <a href="{{ route('admin.dashboard') }}" class="text-white border-b-2 border-[#b58360] pb-1">Dashboard</a>
        <a href="{{ route('admin.users.index') }}" class="text-gray-300 hover:text-white transition">Daftar Akun</a>
        <a href="{{ route('admin.audit.log') }}" class="text-gray-300 hover:text-white transition">Audit Log</a>
        <a href="{{ route('admin.agents.index') }}" class="text-gray-300 hover:text-white transition">Kelola Agent</a>
        <a href="{{ route('admin.properties') }}" class="text-gray-300 hover:text-white transition">Verifikasi Properti</a>
        <a href="{{ route('admin.seller-applications.index') }}" class="text-gray-300 hover:text-white transition">Verifikasi Seller</a>
        <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil Saya</a>
        <span class="text-xs bg-[#b58360] text-white px-2 py-1 rounded uppercase tracking-wide">Admin</span>
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
        </form>
    </div>
</nav>

<main class="max-w-7xl mx-auto px-6 py-8">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Dashboard Admin</h1>
            <p class="text-gray-500 text-sm">
                Ringkasan pengguna, role, properti, transaksi, dan aktivitas audit.
            </p>
        </div>
        <div class="text-sm text-gray-500 mt-2 sm:mt-0">
            <i class="fa-solid fa-clock mr-1"></i> {{ now()->locale('id')->translatedFormat('d F Y H:i:s') }} WIB
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ session('success') }}</div>
    @endif

    <!-- KARTU STATISTIK UTAMA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('admin.users.index') }}" class="block bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-[#b58360] transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total Pengguna</span>
                <i class="fa-solid fa-users text-[#b58360]"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($userStats['total']) }}</p>
            <p class="text-xs text-gray-500 mt-1">
                {{ number_format($userStats['active']) }} aktif ·
                {{ number_format($userStats['pending']) }} pending ·
                {{ number_format($userStats['suspended']) }} suspended
            </p>
        </a>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Akun Terkunci</span>
                <i class="fa-solid fa-lock text-red-500"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($userStats['locked']) }}</p>
            <p class="text-xs text-gray-500 mt-1">lockout_until masih berlaku</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Audit Log</span>
                <i class="fa-solid fa-clipboard-list text-[#b58360]"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($auditStats['total']) }}</p>
            <p class="text-xs text-gray-500 mt-1">
                {{ number_format($auditStats['today']) }} hari ini ·
                {{ number_format($auditStats['last7']) }} 7 hari terakhir
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Pengguna Baru</span>
                <i class="fa-solid fa-user-plus text-emerald-600"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($userStats['new_today']) }}</p>
            <p class="text-xs text-gray-500 mt-1">Terdaftar hari ini</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

        <!-- DISTRIBUSI ROLE -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 lg:col-span-1">
            <h2 class="text-lg font-bold text-navy-dark mb-4">Role Aktif</h2>

            @if($roleStats->isEmpty())
                <p class="text-sm text-gray-500">Belum ada role aktif tercatat.</p>
            @else
                <div class="space-y-3">
                    @foreach($roleStats as $role)
                        @php
                            $pct = $roleMax > 0 ? round($role->total / $roleMax * 100) : 0;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-sm mb-1">
                                <span class="font-medium text-navy-dark">{{ $role->role_name }}</span>
                                <span class="text-gray-500">{{ number_format($role->total) }}</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                <div class="bg-[#b58360] h-2 rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <p class="text-xs text-gray-400 mt-4">
                Sumber: <code class="bg-gray-100 px-1 rounded">user_roles</code> dengan status ACTIVE.
            </p>
        </div>

        <!-- PROPERTI & TRANSAKSI -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-lg font-bold text-navy-dark mb-4">Properti per Status</h2>
            @if($propertyStats->isEmpty())
                <p class="text-sm text-gray-500">Belum ada data properti.</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach($propertyStats as $row)
                        <li class="flex items-center justify-between border-b border-gray-100 pb-2">
                            <span class="text-gray-600">{{ $row->status }}</span>
                            <span class="font-semibold text-navy-dark">{{ number_format($row->total) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-lg font-bold text-navy-dark mb-4">Transaksi per Status</h2>
            @if($transactionStats->isEmpty())
                <p class="text-sm text-gray-500">Belum ada data transaksi.</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach($transactionStats as $row)
                        <li class="flex items-center justify-between border-b border-gray-100 pb-2">
                            <span class="text-gray-600">{{ $row->status }}</span>
                            <span class="font-semibold text-navy-dark">{{ number_format($row->total) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

        <!-- AKSI TERBANYAK -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-lg font-bold text-navy-dark mb-4">Aksi Terbanyak</h2>
            @if($topActions->isEmpty())
                <p class="text-sm text-gray-500">Belum ada aksi tercatat.</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach($topActions as $row)
                        <li class="flex items-center justify-between border-b border-gray-100 pb-2">
                            <span class="font-mono text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded">{{ $row->action_name }}</span>
                            <span class="font-semibold text-navy-dark">{{ number_format($row->total) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- AKTIVITAS AUDIT TERBARU -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden lg:col-span-2">
            <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-navy-dark">Aktivitas Audit Terbaru</h2>
                <a href="{{ route('admin.audit.log') }}" class="text-sm text-[#b58360] hover:underline">
                    Lihat semua <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>

            @if($recentLogs->isEmpty())
                <div class="p-10 text-center">
                    <i class="fa-solid fa-inbox text-4xl text-gray-300 mb-3"></i>
                    <p class="text-gray-500 text-sm">Belum ada aktivitas audit.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100 text-gray-500">
                            <tr class="text-left">
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Waktu</th>
                                <th class="px-4 py-3 font-semibold">User</th>
                                <th class="px-4 py-3 font-semibold">Role</th>
                                <th class="px-4 py-3 font-semibold">Action</th>
                                <th class="px-4 py-3 font-semibold">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentLogs as $log)
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $log->created_at?->locale('id')->translatedFormat('d F Y H:i:s') }} WIB</td>
                                <td class="px-4 py-3 font-medium text-navy-dark">{{ $log->user ? $log->user->username : '#' . $log->actor_id }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $log->actor_role }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-block bg-gray-100 text-gray-700 px-2 py-1 rounded font-mono text-xs">{{ $log->action_name }}</span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-500 whitespace-nowrap">{{ $log->ip_address ?: '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- PINTASAN -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <h2 class="text-lg font-bold text-navy-dark mb-4">Pintasan</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.users.index') }}" class="bg-[#1e293b] hover:bg-[#0f172a] text-white text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-users mr-1"></i> Daftar Akun
            </a>
            <a href="{{ route('admin.audit.log') }}" class="bg-[#b58360] hover:bg-[#9a6b4c] text-white text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-clipboard-list mr-1"></i> Buka Audit Log
            </a>
            <a href="{{ route('admin.properties') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-house-circle-check mr-1"></i> Verifikasi Properti
            </a>
            <a href="{{ route('admin.agents.index') }}" class="bg-[#1e293b] hover:bg-[#0f172a] text-white text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-user-tie mr-1"></i> Kelola Agent
            </a>
            <a href="{{ route('admin.seller-applications.index') }}" class="border border-[#b58360] text-[#9a6b4c] hover:bg-[#b58360] hover:text-white text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-id-card mr-1"></i> Verifikasi Seller
            </a>
            <a href="{{ route('profile') }}" class="bg-[#e2dacb] hover:bg-[#d4c8b4] text-gray-900 text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-user-circle mr-1"></i> Profil Saya
            </a>
            <a href="{{ route('home') }}" class="border border-gray-300 hover:bg-gray-100 text-gray-700 text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-house mr-1"></i> Beranda
            </a>
        </div>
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
