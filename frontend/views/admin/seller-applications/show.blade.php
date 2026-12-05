<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Detail Verifikasi Seller #{{ $application->id }}</title>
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

<main class="max-w-5xl w-full mx-auto px-6 py-8 flex-1">

    <!-- KEMBALI -->
    <div class="mb-5 flex items-center justify-between">
        <a href="{{ route('admin.seller-applications.index', ['status' => $application->status]) }}" class="text-sm text-gray-600 hover:text-navy-dark inline-flex items-center font-medium">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Kembali ke Daftar Pengajuan
        </a>
        <span class="text-xs text-gray-500">ID Pengajuan: <code class="bg-gray-200 px-1.5 py-0.5 rounded">#{{ $application->id }}</code></span>
    </div>

    <!-- FLASH MESSAGES -->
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
    @if($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded mb-6 text-sm">
            <p class="font-bold mb-1">Periksa kembali input Anda:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- BANNER STATUS PENGAJUAN -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-navy-dark">
                Pengajuan Seller — {{ $application->user?->username ?? 'User #' . $application->user_id }}
            </h1>
            <p class="text-xs text-gray-500 mt-1">
                Diajukan pada {{ $application->created_at ? $application->created_at->locale('id')->translatedFormat('d F Y H:i').' WIB' : '-' }}
            </p>
        </div>
        <div>
            @if($application->status === 'PENDING')
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                    <i class="fa-solid fa-hourglass-half mr-1.5"></i> MENUNGGU VERIFIKASI
                </span>
            @elseif($application->status === 'APPROVED')
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold bg-green-100 text-green-700">
                    <i class="fa-solid fa-circle-check mr-1.5"></i> DISETUJUI
                </span>
            @else
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold bg-red-100 text-red-700">
                    <i class="fa-solid fa-circle-xmark mr-1.5"></i> DITOLAK
                </span>
            @endif
        </div>
    </div>

    @if(! $application->isPending())
        <div class="rounded-xl border p-4 mb-6 text-sm {{ $application->status === 'APPROVED' ? 'bg-green-50 border-green-200 text-green-900' : 'bg-red-50 border-red-200 text-red-900' }}">
            <p class="font-bold">
                {{ $application->status === 'APPROVED' ? 'Pengajuan telah disetujui' : 'Pengajuan telah ditolak' }}
            </p>
            <p class="text-xs mt-1">
                Diproses oleh <b>{{ $application->reviewer?->username ?? 'Admin' }}</b>
                pada {{ $application->reviewed_at ? $application->reviewed_at->locale('id')->translatedFormat('d F Y H:i').' WIB' : '-' }}.
            </p>
            @if($application->status === 'REJECTED' && $application->rejection_reason)
                <p class="text-xs mt-2 bg-white/70 border border-red-200 rounded p-2.5">
                    <b>Alasan Penolakan:</b> {{ $application->rejection_reason }}
                </p>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- KOLOM KIRI: DATA PEMOHON & KTP -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-navy-dark border-b border-gray-200 pb-3 mb-4">Informasi Pemohon</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Username</dt>
                        <dd class="font-semibold text-navy-dark">{{ $application->user?->username ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Email</dt>
                        <dd class="font-medium text-gray-800">{{ $application->user?->email ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Nomor Telepon</dt>
                        <dd class="font-medium text-gray-800">{{ $application->user?->phone ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Status Akun</dt>
                        <dd class="font-semibold text-gray-800">{{ $application->user?->status ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-navy-dark border-b border-gray-200 pb-3 mb-4">Identitas &amp; Foto KTP</h2>

                <div class="mb-4">
                    <span class="block text-xs uppercase tracking-wide font-semibold text-gray-400">NIK (16 Digit)</span>
                    <p class="text-base font-mono font-bold text-navy-dark mt-1">
                        {{ $identity?->nik_encrypted ?? '-' }}
                    </p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs uppercase tracking-wide font-semibold text-gray-400">Foto KTP (Terenkripsi)</span>
                        @if($identity?->ktpFile)
                            <a href="{{ route('admin.seller-applications.ktp', $application) }}" target="_blank" rel="noopener noreferrer"
                               class="text-xs text-[#9a6b4c] hover:underline font-semibold">
                                <i class="fa-solid fa-up-right-from-square mr-1"></i> Buka Ukuran Penuh
                            </a>
                        @endif
                    </div>

                    @if($identity?->ktpFile)
                        <div class="border border-gray-200 rounded-lg overflow-hidden bg-gray-100 p-2">
                            <img src="{{ route('admin.seller-applications.ktp', $application) }}"
                                 alt="Foto KTP {{ $application->user?->username ?? 'Pemohon' }}"
                                 class="w-full max-h-96 object-contain mx-auto rounded"
                                 onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                            <p class="hidden text-xs text-red-600 text-center py-6">
                                Gagal memuat atau mendekripsi foto KTP.
                            </p>
                        </div>
                        <p class="text-[11px] text-gray-400 mt-2">
                            Tipe: {{ $identity->ktpFile->mime_type }} · Ukuran: {{ number_format(($identity->ktpFile->file_size ?? 0) / 1024, 1) }} KB
                        </p>
                    @else
                        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 text-xs">
                            Foto KTP belum tersedia untuk pengajuan ini.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: REKENING & KEPUTUSAN ADMIN -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-bold text-navy-dark border-b border-gray-200 pb-3 mb-4">Rekening Pencairan Dana</h2>

                @if($bank)
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500">Nama Bank</dt>
                            <dd class="font-semibold text-navy-dark">{{ $bank->bank_name }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500">Nomor Rekening</dt>
                            <dd class="font-mono font-semibold text-gray-800">{{ $bank->masked_number }}</dd>
                        </div>
                        <div class="pt-2 border-t border-gray-100">
                            <dt class="text-xs uppercase tracking-wide font-semibold text-gray-400">Nama Pemilik Rekening</dt>
                            <dd class="text-base font-bold text-navy-dark mt-1">{{ $bank->account_holder_name ?? '-' }}</dd>
                        </div>
                    </dl>
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 mt-4 text-xs text-amber-900">
                        <i class="fa-solid fa-circle-info mr-1"></i>
                        Cocokkan <b>Nama Pemilik Rekening</b> di atas dengan nama yang tertera pada <b>Foto KTP</b>.
                    </div>
                @else
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 text-xs">
                        Data rekening belum tersedia untuk pemohon ini.
                    </div>
                @endif
            </div>

            @if($application->isPending())
                <!-- KEPUTUSAN VERIFIKASI -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-6">
                    <h2 class="text-lg font-bold text-navy-dark border-b border-gray-200 pb-3">Keputusan Verifikasi</h2>

                    <!-- FORM SETUJUI -->
                    <form action="{{ route('admin.seller-applications.approve', $application) }}" method="POST" class="space-y-4">
                        @csrf
                        <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 bg-gray-50 cursor-pointer text-xs text-gray-700">
                            <input type="checkbox" name="name_matched" value="1" required {{ old('name_matched') ? 'checked' : '' }}
                                   class="mt-0.5 rounded border-gray-300 text-green-600 focus:ring-green-500">
                            <span>
                                Saya mengonfirmasi bahwa foto KTP jelas, NIK valid, dan <b>nama pemilik rekening sama dengan nama di KTP</b>.
                            </span>
                        </label>
                        @error('name_matched')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <button type="submit"
                                class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition shadow-sm">
                            <i class="fa-solid fa-circle-check mr-1.5"></i> Setujui &amp; Aktifkan Role Seller
                        </button>
                    </form>

                    <div class="border-t border-gray-200 pt-5">
                        <!-- FORM TOLAK -->
                        <form action="{{ route('admin.seller-applications.reject', $application) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label for="rejection_reason" class="block text-sm font-semibold text-gray-700 mb-1">
                                    Tolak Pengajuan
                                </label>
                                <textarea id="rejection_reason" name="rejection_reason" rows="3" minlength="10" maxlength="500" required
                                          placeholder="Jelaskan alasan penolakan (min. 10 karakter), misalnya: Foto KTP buram atau nama pemilik rekening tidak sama dengan KTP."
                                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400">{{ old('rejection_reason') }}</textarea>
                                @error('rejection_reason')
                                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit"
                                    class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition">
                                <i class="fa-solid fa-circle-xmark mr-1.5"></i> Tolak Pengajuan
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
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
