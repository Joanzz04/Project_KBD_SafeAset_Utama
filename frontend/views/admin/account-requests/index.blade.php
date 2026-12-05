<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Pengajuan Akun</title>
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
        <a href="{{ route('admin.account-requests.index') }}" class="text-white border-b-2 border-[#b58360] pb-1">Pengajuan Akun</a>
        <a href="{{ route('admin.password-resets.index') }}" class="text-gray-300 hover:text-white transition">Permintaan Reset</a>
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

<main class="max-w-7xl w-full mx-auto px-6 py-8 flex-1">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Pengajuan Akun Baru</h1>
            <p class="text-gray-500 text-sm">Akun hasil registrasi belum aktif. Periksa lalu setujui atau tolak.</p>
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

    <!-- RINGKASAN -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <a href="{{ route('admin.account-requests.index', ['tab' => 'PENDING']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-amber-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Menunggu Persetujuan</p>
            <p class="text-3xl font-bold text-amber-600 mt-1">{{ $counts['PENDING'] }}</p>
        </a>
        <a href="{{ route('admin.account-requests.index', ['tab' => 'APPROVED']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-green-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Disetujui</p>
            <p class="text-3xl font-bold text-green-600 mt-1">{{ $counts['APPROVED'] }}</p>
        </a>
        <a href="{{ route('admin.account-requests.index', ['tab' => 'REJECTED']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-red-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ditolak</p>
            <p class="text-3xl font-bold text-red-600 mt-1">{{ $counts['REJECTED'] }}</p>
        </a>
    </div>

    <!-- TAB FILTER -->
    <div class="flex flex-wrap gap-2 mb-6">
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.account-requests.index', ['tab' => $key]) }}"
               class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $tab === $key ? 'bg-[#9a6b4c] text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100' }}">
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <!-- TABEL -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($requests->isEmpty())
            <div class="p-12 text-center">
                <i class="fa-solid fa-folder-open text-5xl text-gray-300 mb-4"></i>
                <p class="text-gray-600 text-base font-medium">Tidak ada pengajuan pada tab {{ $tabs[$tab] ?? $tab }}.</p>
                <p class="text-gray-400 text-sm mt-1">Pendaftar baru akan muncul di sini untuk diperiksa.</p>
            </div>
        @else
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-navy-dark">Daftar Pengajuan</h2>
                <span class="text-sm text-gray-500">Total: {{ $requests->total() }} akun</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 text-gray-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">ID</th>
                            <th class="px-4 py-3 font-semibold">Nama Pengguna</th>
                            <th class="px-4 py-3 font-semibold">Email</th>
                            <th class="px-4 py-3 font-semibold">Telepon</th>
                            <th class="px-4 py-3 font-semibold">Peran</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold">Terdaftar</th>
                            <th class="px-4 py-3 font-semibold text-right">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($requests as $account)
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 text-gray-500">#{{ $account->id }}</td>
                                <td class="px-4 py-3 font-semibold text-navy-dark">{{ $account->username }}</td>
                                <td class="px-4 py-3 text-gray-600 break-all">{{ $account->safe_email }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $account->safe_phone }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ ucfirst(strtolower($account->role_name)) }}</td>
                                <td class="px-4 py-3">
                                    @if($account->role_status === 'PENDING')
                                        <span class="inline-block px-2 py-1 rounded text-xs font-semibold bg-amber-100 text-amber-700">Menunggu</span>
                                    @elseif($account->role_status === 'ACTIVE')
                                        <span class="inline-block px-2 py-1 rounded text-xs font-semibold bg-green-100 text-green-700">Aktif</span>
                                    @else
                                        <span class="inline-block px-2 py-1 rounded text-xs font-semibold bg-red-100 text-red-700">Ditolak</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-500 text-xs">
                                    {{ optional($account->created_at)->locale('id')->translatedFormat('d F Y H:i') }} WIB
                                </td>
                                <td class="px-4 py-3">
                                    @if($account->role_status === 'PENDING')
                                        <div class="flex flex-col gap-2 items-end">
                                            <form method="POST" action="{{ route('admin.account-requests.approve', $account->id) }}">
                                                @csrf
                                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5 rounded transition">
                                                    <i class="fa-solid fa-check mr-1"></i> Setujui
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.account-requests.reject', $account->id) }}" class="flex flex-col gap-1 items-end">
                                                @csrf
                                                <input type="text" name="note" required minlength="5" maxlength="500"
                                                       placeholder="Alasan penolakan"
                                                       class="w-40 px-2 py-1 border border-gray-300 rounded text-xs focus:outline-none focus:border-[#9a6b4c]">
                                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded transition">
                                                    <i class="fa-solid fa-xmark mr-1"></i> Tolak
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">Sudah diproses</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</main>

<footer class="bg-navy-dark text-gray-400 text-center text-xs py-4">
    &copy; {{ date('Y') }} SafeAsset. Sistem Escrow Properti.
</footer>
</body>
</html>
