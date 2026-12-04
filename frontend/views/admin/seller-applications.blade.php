<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Pengajuan Seller</title>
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
        <a href="{{ route('admin.dashboard') }}" class="text-gray-300 hover:text-white transition">Dashboard</a>
        <a href="{{ route('admin.seller-applications.index') }}" class="text-white border-b-2 border-[#b58360] pb-1">Pengajuan Seller</a>
        <a href="{{ route('admin.properties') }}" class="text-gray-300 hover:text-white transition">Verifikasi Properti</a>
        <a href="{{ route('admin.agents.index') }}" class="text-gray-300 hover:text-white transition">Kelola Agent</a>
        <a href="{{ route('audit.log') }}" class="text-gray-300 hover:text-white transition">Audit Log</a>
        <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil Saya</a>
        <span class="text-xs bg-[#b58360] text-white px-2 py-1 rounded uppercase tracking-wide">Admin</span>
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
        </form>
    </div>
</nav>

<main class="max-w-7xl mx-auto px-6 py-8">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Pengajuan Menjadi Seller</h1>
            <p class="text-gray-500 text-sm">Tinjau permohonan user. Role baru berubah setelah disetujui.</p>
        </div>
        <div class="text-sm text-gray-500 mt-2 sm:mt-0">
            <i class="fa-solid fa-clock mr-1"></i> {{ now()->locale('id')->translatedFormat('d F Y H:i:s') }} WIB
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="bg-red-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Menunggu</span>
                <i class="fa-solid fa-hourglass-half text-amber-500"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($stats['pending']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Disetujui</span>
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($stats['approved']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Ditolak</span>
                <i class="fa-solid fa-circle-xmark text-red-500"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ number_format($stats['rejected']) }}</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 mb-4">
        @foreach(['PENDING' => 'Menunggu', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'ALL' => 'Semua'] as $value => $label)
            <a href="{{ route('admin.seller-applications.index', ['status' => $value]) }}"
               class="text-xs font-semibold px-3 py-2 rounded border transition {{ ($status ?? 'PENDING') === $value ? 'bg-navy-dark text-white border-navy-dark' : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($applications->isEmpty())
            <div class="p-10 text-center text-sm text-gray-500">
                <i class="fa-solid fa-inbox text-3xl text-gray-300 mb-3 block"></i>
                Belum ada pengajuan seller.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[11px] tracking-wide">
                        <tr>
                            <th class="text-left px-5 py-3">Pemohon</th>
                            <th class="text-left px-5 py-3">KYC</th>
                            <th class="text-left px-5 py-3">Diajukan</th>
                            <th class="text-left px-5 py-3">Status</th>
                            <th class="text-left px-5 py-3">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($applications as $application)
                            <tr class="align-top">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-navy-dark">{{ $application->user?->username ?? '—' }}</p>
                                    <p class="text-xs text-gray-500">{{ $application->user?->email ?? '—' }}</p>
                                    <p class="text-xs text-gray-400 mt-1">User ID: {{ $application->user_id }}</p>
                                </td>
                                <td class="px-5 py-4 max-w-xs">
                                    <a href="{{ route('admin.seller-applications.show', $application) }}" class="text-xs font-semibold text-[#b58360] hover:underline">
                                        Lihat detail KYC
                                    </a>
                                    @if($application->rejection_reason)
                                        <p class="text-xs text-red-600 mt-2 whitespace-pre-line">Alasan: {{ $application->rejection_reason }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-500 whitespace-nowrap">
                                    {{ $application->created_at?->locale('id')->translatedFormat('d F Y H:i') }} WIB
                                </td>
                                <td class="px-5 py-4">
                                    @if($application->status === 'PENDING')
                                        <span class="text-[11px] font-bold px-2.5 py-1 rounded bg-amber-100 text-amber-800">PENDING</span>
                                    @elseif($application->status === 'APPROVED')
                                        <span class="text-[11px] font-bold px-2.5 py-1 rounded bg-green-100 text-green-800">APPROVED</span>
                                    @else
                                        <span class="text-[11px] font-bold px-2.5 py-1 rounded bg-red-100 text-red-800">REJECTED</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 min-w-[260px]">
                                    @if($application->status === 'PENDING')
                                        <form action="{{ route('admin.seller-applications.approve', $application) }}" method="POST" class="mb-2">
                                            @csrf
                                            <label class="flex items-start gap-2 text-[11px] text-gray-600 mb-2">
                                                <input type="checkbox" name="name_matched" value="1" required class="mt-0.5">
                                                <span>Nama rekening sama dengan nama di KTP.</span>
                                            </label>
                                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold py-2 px-3 rounded transition">
                                                Setujui &amp; Jadikan Seller
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.seller-applications.reject', $application) }}" method="POST">
                                            @csrf
                                            <input type="text" name="rejection_reason" minlength="10" maxlength="500" required
                                                   class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-xs mb-1.5 focus:outline-none focus:ring-2 focus:ring-red-300"
                                                   placeholder="Alasan penolakan (min. 10 karakter)">
                                            <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white text-xs font-semibold py-2 px-3 rounded transition">
                                                Tolak Pengajuan
                                            </button>
                                        </form>
                                    @else
                                        <p class="text-xs text-gray-600">
                                            Oleh: <b>{{ $application->reviewer?->username ?? '—' }}</b>
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            {{ $application->reviewed_at?->locale('id')->translatedFormat('d F Y H:i') ?? '—' }} WIB
                                        </p>
                                        @if($application->rejection_reason)
                                            <p class="text-xs text-red-600 mt-1">Alasan: {{ $application->rejection_reason }}</p>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 border-t border-gray-100">
                {{ $applications->links() }}
            </div>
        @endif
    </div>
</main>

</body>
</html>
