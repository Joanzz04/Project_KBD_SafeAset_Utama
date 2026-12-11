<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Audit Trail</title>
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
    <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
    </a>
    <div class="flex items-center space-x-6 text-sm">
        <a href="{{ route('admin.dashboard') }}" class="text-gray-300 hover:text-white transition">Dashboard</a>
        <a href="{{ route('admin.users.index') }}" class="text-gray-300 hover:text-white transition">Daftar Akun</a>
        <a href="{{ route('admin.audit.log') }}" class="text-white border-b-2 border-[#b58360] pb-1">Audit Log</a>
        <a href="{{ route('admin.agents.index') }}" class="text-gray-300 hover:text-white transition">Kelola Agent</a>
        <a href="{{ route('admin.seller-applications.index') }}" class="text-gray-300 hover:text-white transition">Verifikasi Seller</a>
        @auth
            <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil Saya</a>
            <span class="text-xs bg-[#b58360] text-white px-2 py-1 rounded uppercase tracking-wide">Admin</span>
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
            </form>
        @else
            <a href="{{ route('auth.form') }}" class="bg-[#e2dacb] text-gray-900 font-semibold px-4 py-2 rounded hover:bg-[#d4c8b4] transition">Masuk</a>
        @endauth
    </div>
</nav>

<main class="max-w-7xl mx-auto px-6 py-8">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Audit Trail</h1>
            <p class="text-gray-500 text-sm">Riwayat aksi dan transaksi pengguna sistem (tabel <code class="bg-gray-200 px-1 rounded">transaction_logs</code>).</p>
        </div>
        <div class="text-sm text-gray-500 mt-2 sm:mt-0">
            <i class="fa-solid fa-clock mr-1"></i> {{ now()->locale('id')->translatedFormat('d F Y H:i:s') }} WIB
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ session('success') }}</div>
    @endif

    <!-- FILTER -->
    <form method="GET" action="{{ route('admin.audit.log') }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Actor (User)</label>
                <select name="actor_id" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                    <option value="">-- Semua User --</option>
                    @foreach($actors as $actor)
                        <option value="{{ $actor->id }}" {{ request('actor_id') == $actor->id ? 'selected' : '' }}>
                            {{ $actor->username }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Role</label>
                <select name="actor_role" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                    <option value="">-- Semua Role --</option>
                    @foreach($roles as $role)
                        <option value="{{ $role }}" {{ request('actor_role') == $role ? 'selected' : '' }}>{{ $role }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Action</label>
                <input type="text" name="action_name" value="{{ request('action_name') }}" placeholder="Contoh: APPROVE_RELEASE"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">IP Address</label>
                <input type="text" name="ip_address" value="{{ request('ip_address') }}" placeholder="Contoh: 192.168.1.1"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                <input type="date" name="from" value="{{ request('from') }}" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="to" value="{{ request('to') }}" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
            </div>
        </div>
        <div class="flex justify-end items-center gap-3 mt-4">
            <a href="{{ route('admin.audit.log') }}" class="text-sm text-gray-500 hover:text-gray-800 underline">Reset</a>
            <button type="submit" class="bg-[#b58360] hover:bg-[#9a6b4c] text-white font-semibold px-5 py-2 rounded-md text-sm transition flex items-center gap-2">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
        </div>
    </form>

    @if($auditLogs->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
            <i class="fa-solid fa-inbox text-5xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">Belum ada data audit.</p>
            <p class="text-gray-400 text-sm mt-1">
                @if(request()->hasAny(['actor_id','actor_role','action_name','ip_address','from','to']))
                    Coba longgarkan filter, atau
                    <a href="{{ route('admin.audit.log') }}" class="text-[#b58360] underline">reset filter</a>.
                @else
                    Lakukan aktivitas di sistem untuk melihat log di sini.
                @endif
            </p>
        </div>
    @else
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-navy-dark">Daftar Log</h2>
                <span class="text-sm text-gray-500">Total: {{ $auditLogs->total() }} record</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100 text-gray-500">
                        <tr class="text-left">
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Waktu</th>
                            <th class="px-4 py-3 font-semibold">User</th>
                            <th class="px-4 py-3 font-semibold">Role</th>
                            <th class="px-4 py-3 font-semibold">Action</th>
                            <th class="px-4 py-3 font-semibold">Transaksi</th>
                            <th class="px-4 py-3 font-semibold">Nilai Sebelum</th>
                            <th class="px-4 py-3 font-semibold">Nilai Sesudah</th>
                            <th class="px-4 py-3 font-semibold">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($auditLogs as $log)
                        <tr class="border-b border-gray-100 hover:bg-gray-50 align-top">
                            <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $log->created_at?->locale('id')->translatedFormat('d F Y H:i:s') }} WIB</td>
                            <td class="px-4 py-3 font-medium text-navy-dark">{{ $log->user ? $log->user->username : ($log->actor_id ? '#' . $log->actor_id : 'GUEST') }}</td>
                            <td class="px-4 py-3">{{ $log->actor_role }}</td>
                            <td class="px-4 py-3"><span class="inline-block bg-gray-100 text-gray-700 px-2 py-1 rounded font-mono text-xs">{{ $log->action_name }}</span></td>
                            <td class="px-4 py-3 text-gray-600">{{ $log->transaction_id ? '#' . $log->transaction_id : '—' }}</td>
                            <td class="px-4 py-3 text-gray-600 max-w-xs break-words whitespace-pre-line text-xs leading-relaxed">{{ $log->old_value_human }}</td>
                            <td class="px-4 py-3 text-gray-600 max-w-xs break-words whitespace-pre-line text-xs leading-relaxed">{{ $log->new_value_human }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-500 whitespace-nowrap">{{ $log->ip_address ?: '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $auditLogs->links() }}
            </div>
        </div>
    @endif
</main>

<!-- FOOTER RESPONSIVE -->
    <footer class="bg-[#0f172a] text-gray-400 text-xs py-6 mt-auto w-full border-t border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
        
        <!-- KIRI: Brand & Console -->
        <p class="flex items-center">
            <i class="fa-solid fa-shield-alt mr-2 text-gray-500 text-sm"></i>
            <span>
                SafeAsset Protocol 
                @auth
                    — {{ auth()->user()->isAdmin() ? 'Admin' : (auth()->user()->isAgent() ? 'Agent' : (auth()->user()->isSeller() ? 'Seller' : 'Buyer')) }} Console
                @endauth
            </span>
        </p>

        <!-- KANAN: Copyright -->
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
        
    </div>
</footer>

</body>
</html>
