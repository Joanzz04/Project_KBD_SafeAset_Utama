<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Detail Pengajuan Seller</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy { background-color: #1e293b; }
        .bg-navy-dark { background-color: #0f172a; }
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

<main class="max-w-5xl mx-auto px-6 py-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Detail Pengajuan Seller</h1>
            <p class="text-gray-500 text-sm">Verifikasi identitas, rekening, dan foto KTP sebelum mengambil keputusan.</p>
        </div>
        <a href="{{ route('admin.seller-applications.index') }}" class="text-sm text-gray-500 hover:text-gray-800 underline">Kembali</a>
    </div>

    @if(session('error'))
        <div class="bg-red-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="bg-red-600 text-white text-center py-2.5 rounded mb-4 text-sm">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-lg font-bold text-navy-dark border-b pb-2 mb-4">Pemohon</h2>
            <dl class="text-sm space-y-2">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Username</dt><dd class="font-semibold text-right">{{ $application->user?->username ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Email</dt><dd class="font-semibold text-right break-all">{{ $application->user?->email ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">User ID</dt><dd class="font-semibold text-right">{{ $application->user_id }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Diajukan</dt><dd class="font-semibold text-right">{{ $application->created_at?->locale('id')->translatedFormat('d F Y H:i:s') }} WIB</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Status</dt><dd class="font-semibold text-right">{{ $application->status }}</dd></div>
            </dl>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-lg font-bold text-navy-dark border-b pb-2 mb-4">Identitas & Rekening</h2>
            <dl class="text-sm space-y-2">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">NIK</dt><dd class="font-semibold text-right">{{ $identity?->nik_encrypted ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Bank</dt><dd class="font-semibold text-right">{{ $bank?->bank_name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">No. Rekening</dt><dd class="font-semibold text-right">{{ $bank?->masked_number ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Nama Pemilik</dt><dd class="font-semibold text-right">{{ $bank?->account_holder_name ?? '—' }}</dd></div>
            </dl>
            @if($identity?->ktpFile)
                <a href="{{ route('admin.seller-applications.ktp', $application) }}" target="_blank" rel="noopener"
                   class="mt-4 inline-block bg-navy-dark hover:bg-navy text-white text-xs font-semibold px-4 py-2 rounded transition">
                    <i class="fa-solid fa-id-card mr-1"></i> Buka Foto KTP
                </a>
            @else
                <p class="text-xs text-red-600 mt-4">Foto KTP tidak tersedia.</p>
            @endif
        </div>
    </div>

    @if($application->status === 'PENDING')
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-lg font-bold text-navy-dark border-b pb-2 mb-4">Keputusan Admin</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <form action="{{ route('admin.seller-applications.approve', $application) }}" method="POST">
                    @csrf
                    <label class="flex items-start gap-2 text-xs text-gray-600 mb-3">
                        <input type="checkbox" name="name_matched" value="1" required class="mt-0.5">
                        <span>Saya sudah mencocokkan nama rekening dengan nama di KTP.</span>
                    </label>
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 px-4 rounded transition">
                        Setujui &amp; Jadikan Seller
                    </button>
                </form>

                <form action="{{ route('admin.seller-applications.reject', $application) }}" method="POST">
                    @csrf
                    <label for="rejection_reason" class="block text-xs font-semibold text-gray-600 mb-1">Alasan penolakan (min. 10 karakter)</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" minlength="10" maxlength="500" required
                              class="w-full border border-gray-300 rounded px-3 py-2 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-red-300"
                              placeholder="Jelaskan alasan penolakan agar pemohon dapat memperbaiki pengajuannya."></textarea>
                    <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white text-sm font-semibold py-2.5 px-4 rounded transition">
                        Tolak Pengajuan
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 text-sm">
            <p class="text-gray-600">
                Diproses oleh <b>{{ $application->reviewer?->username ?? '—' }}</b>
                pada {{ $application->reviewed_at?->locale('id')->translatedFormat('d F Y H:i:s') ?? '—' }} WIB.
            </p>
            @if($application->rejection_reason)
                <p class="text-red-600 mt-2">Alasan penolakan: {{ $application->rejection_reason }}</p>
            @endif
        </div>
    @endif
</main>

</body>
</html>
