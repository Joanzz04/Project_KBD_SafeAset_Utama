<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Permintaan Reset Kata Sandi</title>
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

@php
    $tabs = ['PENDING' => 'Menunggu', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'ALL' => 'Semua'];
@endphp

<!-- NAVBAR -->
<nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
    <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
    </a>
    <div class="flex items-center space-x-6 text-sm">
        <a href="{{ route('admin.dashboard') }}" class="text-gray-300 hover:text-white transition">Dashboard</a>
        <a href="{{ route('admin.account-requests.index') }}" class="text-gray-300 hover:text-white transition">Pengajuan Akun</a>
        <a href="{{ route('admin.users.index') }}" class="text-gray-300 hover:text-white transition">Daftar Akun</a>
        <a href="{{ route('admin.password-resets.index') }}" class="text-white border-b-2 border-[#b58360] pb-1">Permintaan Reset</a>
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

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Permintaan Reset Kata Sandi</h1>
            <p class="text-gray-500 text-sm">Diajukan pengguna dari halaman login. Setujui untuk membuat sandi sementara, atau tolak dengan alasan.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-600 hover:text-navy-dark mt-3 sm:mt-0 inline-flex items-center">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Kembali ke Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 px-4 rounded mb-4 text-sm font-medium">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-600 text-white text-center py-2.5 px-4 rounded mb-4 text-sm font-medium">{{ session('error') }}</div>
    @endif
    @if(session('temp_password'))
        <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-4 rounded mb-5 text-sm">
            <p class="font-semibold mb-1"><i class="fa-solid fa-key mr-1"></i> Sandi sementara untuk {{ session('temp_password_username') }}</p>
            <p class="font-mono text-lg bg-white border border-amber-300 rounded px-3 py-2 inline-block select-all">{{ session('temp_password') }}</p>
            <p class="text-xs text-amber-800 mt-2">Hanya tampil sekali. Sampaikan lewat kanal aman; pengguna wajib mengganti sandi saat login.</p>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded mb-4 text-sm">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <a href="{{ route('admin.password-resets.index', ['tab' => 'PENDING']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-amber-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Menunggu Keputusan</p>
            <p class="text-3xl font-bold text-amber-600 mt-1">{{ $counts['PENDING'] }}</p>
        </a>
        <a href="{{ route('admin.password-resets.index', ['tab' => 'APPROVED']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-green-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Disetujui</p>
            <p class="text-3xl font-bold text-green-600 mt-1">{{ $counts['APPROVED'] }}</p>
        </a>
        <a href="{{ route('admin.password-resets.index', ['tab' => 'REJECTED']) }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:border-red-300 transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ditolak</p>
            <p class="text-3xl font-bold text-red-600 mt-1">{{ $counts['REJECTED'] }}</p>
        </a>
    </div>

    <div class="flex flex-wrap gap-2 mb-6">
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.password-resets.index', ['tab' => $key]) }}"
               class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $tab === $key ? 'bg-[#9a6b4c] text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100' }}">
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($requests->isEmpty())
            <div class="p-12 text-center">
                <i class="fa-solid fa-key text-5xl text-gray-300 mb-4"></i>
                <p class="text-gray-600 text-base font-medium">Tidak ada permintaan pada tab {{ $tabs[$tab] ?? $tab }}.</p>
                <p class="text-gray-400 text-sm mt-1">Permintaan baru dari halaman login akan muncul di sini.</p>
            </div>
        @else
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-navy-dark">Daftar Permintaan</h2>
                <span class="text-sm text-gray-500">Total: {{ $requests->total() }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 text-gray-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">ID</th>
                            <th class="px-4 py-3 font-semibold">Pemohon</th>
                            <th class="px-4 py-3 font-semibold">Status Akun</th>
                            <th class="px-4 py-3 font-semibold">Catatan Pemohon</th>
                            <th class="px-4 py-3 font-semibold">Diajukan</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold">Keputusan Admin</th>
                            <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($requests as $item)
                            @php
                                $isPending = $item->status === 'PENDING';
                                $isExpired = $item->expired;
                                $statusClass = [
                                    'PENDING'  => 'bg-amber-100 text-amber-700',
                                    'APPROVED' => 'bg-green-100 text-green-700',
                                    'REJECTED' => 'bg-red-100 text-red-700',
                                ][$item->status] ?? 'bg-gray-100 text-gray-600';
                            @endphp
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-4 text-gray-500">#{{ $item->id }}</td>
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-navy-dark">{{ $item->username }}</p>
                                    <p class="text-xs text-gray-400">IP {{ $item->requested_ip ?: '-' }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="text-xs font-semibold {{ $item->user_status === 'ACTIVE' ? 'text-green-600' : 'text-gray-500' }}">
                                        {{ $item->user_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-gray-600 max-w-xs">
                                    {{ $item->request_note ?: '-' }}
                                </td>
                                <td class="px-4 py-4 text-gray-500 whitespace-nowrap">
                                    {{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}
                                    @if($isExpired)
                                        <span class="block text-xs text-red-600 font-semibold mt-1">Kedaluwarsa</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-block px-2 py-1 rounded text-xs font-semibold {{ $statusClass }}">{{ $item->status }}</span>
                                </td>
                                <td class="px-4 py-4 text-xs text-gray-500">
                                    @if($item->reviewed_at)
                                        <p>{{ $item->reviewer_username ?: '-' }}</p>
                                        <p>{{ \Illuminate\Support\Carbon::parse($item->reviewed_at)->format('d/m/Y H:i') }}</p>
                                        @if($item->review_note)
                                            <p class="text-gray-600 mt-1">"{{ $item->review_note }}"</p>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right">
                                    @if($isPending)
                                        <div class="flex flex-col items-end gap-2">
                                            <form method="POST" action="{{ route('admin.password-resets.approve', $item->id) }}"
                                                  onsubmit="return confirm('Setujui permintaan reset untuk {{ $item->username }}? Sandi lama langsung tidak berlaku.')">
                                                @csrf
                                                <button type="submit" @disabled($isExpired)
                                                        class="inline-flex items-center text-xs font-semibold px-3 py-1.5 rounded transition {{ $isExpired ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-green-600 hover:bg-green-700 text-white' }}">
                                                    <i class="fa-solid fa-check mr-1.5"></i> Setujui
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.password-resets.reject', $item->id) }}" class="w-48">
                                                @csrf
                                                <input type="text" name="review_note" required minlength="5" maxlength="500"
                                                       placeholder="Alasan penolakan (wajib)"
                                                       class="w-full mb-1 px-2 py-1.5 border border-gray-300 rounded text-xs focus:outline-none focus:border-red-400">
                                                <button type="submit" class="w-full inline-flex items-center justify-center text-xs font-semibold px-3 py-1.5 rounded bg-red-600 hover:bg-red-700 text-white transition">
                                                    <i class="fa-solid fa-xmark mr-1.5"></i> Tolak
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">Selesai</span>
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

</body>
</html>
