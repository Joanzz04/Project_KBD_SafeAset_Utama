<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invest Property - SafeAsset</title>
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
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen flex flex-col">

    @include('partials.public-nav', ['activeNav' => 'invest'])

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 text-sm font-medium">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-600 text-white text-center py-2.5 text-sm font-medium">{{ session('error') }}</div>
    @endif

    <!-- HEADER BANNER -->
    <section class="bg-navy text-white py-12 px-6">
        <div class="max-w-5xl mx-auto flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-widest text-[#e2dacb] font-semibold mb-2">SafeAsset Seller Portal</p>
                <h1 class="text-3xl md:text-4xl font-bold">Invest Property — Daftarkan Properti Anda</h1>
                <p class="text-gray-300 text-sm mt-2 max-w-2xl">
                    Halaman khusus bagi pemilik properti dan penjual (Seller) untuk mengunggah serta mendaftarkan properti terverifikasi di SafeAsset.
                </p>
            </div>
            @auth
                @if(auth()->user()->isSeller())
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('properties.index') }}" class="bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold px-4 py-2.5 rounded-lg transition">
                            <i class="fa-solid fa-list mr-1"></i> Listing Saya
                        </a>
                        <a href="{{ route('offers.received') }}" class="bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold px-4 py-2.5 rounded-lg transition">
                            <i class="fa-solid fa-inbox mr-1"></i> Penawaran Masuk
                        </a>
                    </div>
                @endif
            @endauth
        </div>
    </section>

    <main class="max-w-5xl w-full mx-auto px-6 py-10 space-y-10 flex-1">

        @auth
            @if(auth()->user()->isSeller())
                <!-- FORM UPLOAD PROPERTI UNTUK SELLER AKTIF -->
                <section>
                    <div class="mb-5">
                        <h2 class="text-2xl font-bold text-navy-dark">Upload &amp; Daftarkan Properti Baru</h2>
                        <p class="text-sm text-gray-500 mt-1">
                            Lengkapi data properti, unggah sertifikat, dan pilih agent penanggung jawab. Listing akan berstatus <b>Menunggu Verifikasi</b> sebelum tayang di halaman Properties.
                        </p>
                    </div>

                    @include('properties._form', [
                        'agents' => $agents,
                        'cancelUrl' => route('properties.index'),
                        'cancelLabel' => 'Lihat Listing Saya',
                    ])
                </section>
            @elseif(auth()->user()->isAdmin() || auth()->user()->isAgent())
                <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-8 text-center">
                    <div class="w-14 h-14 bg-blue-50 text-blue-700 rounded-full flex items-center justify-center mx-auto mb-4 text-xl">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <h2 class="text-xl font-bold text-gray-800 mb-2">
                        Anda Masuk sebagai {{ auth()->user()->isAdmin() ? 'Admin' : 'Agent' }}
                    </h2>
                    <p class="text-sm text-gray-500 max-w-lg mx-auto mb-6">
                        Halaman upload properti hanya tersedia untuk akun Penjual (Seller). Akun internal mengelola verifikasi dan pengawasan listing melalui dashboard.
                    </p>
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('agent.dashboard') }}"
                       class="inline-block bg-gold text-white text-sm font-semibold px-6 py-2.5 rounded-lg transition">
                        Buka Dashboard {{ auth()->user()->isAdmin() ? 'Admin' : 'Agent' }}
                    </a>
                </section>
            @else
                <!-- BUYER: PERLU AKTIVASI SELLER (KYC) TERLEBIH DAHULU -->
                <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-8">
                    @if($application && $application->status === 'PENDING')
                        <div class="max-w-2xl mx-auto text-center">
                            <div class="w-14 h-14 bg-amber-50 text-amber-700 rounded-full flex items-center justify-center mx-auto mb-4 text-xl">
                                <i class="fa-solid fa-hourglass-half"></i>
                            </div>
                            <h2 class="text-xl font-bold text-gray-800 mb-2">Pengajuan Seller Sedang Ditinjau</h2>
                            <p class="text-sm text-gray-600 mb-6">
                                Anda sudah mengajukan verifikasi Seller pada
                                <b>{{ $application->created_at?->locale('id')->translatedFormat('d F Y H:i') }} WIB</b>.
                                Setelah disetujui admin, form upload properti akan terbuka otomatis di halaman ini.
                            </p>
                            <a href="{{ route('seller.apply') }}" class="inline-block bg-gold text-white text-sm font-semibold px-6 py-2.5 rounded-lg transition">
                                Lihat Status Pengajuan
                            </a>
                        </div>
                    @else
                        <div class="max-w-2xl mx-auto text-center">
                            <div class="w-14 h-14 bg-amber-50 text-gold rounded-full flex items-center justify-center mx-auto mb-4 text-xl">
                                <i class="fa-solid fa-store"></i>
                            </div>
                            <h2 class="text-xl font-bold text-gray-800 mb-2">Aktifkan Akun Penjual (Seller) untuk Upload Properti</h2>
                            <p class="text-sm text-gray-600 mb-5">
                                Saat ini akun Anda berperan sebagai <b>Pembeli (Buyer)</b>. Untuk mendaftarkan dan mengunggah properti di SafeAsset, ajukan verifikasi Seller (NIK, foto KTP, dan rekening bank) terlebih dahulu.
                            </p>

                            @if($application && $application->status === 'REJECTED')
                                <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-xs text-red-700 mb-5 text-left">
                                    <b>Pengajuan Seller sebelumnya ditolak.</b>
                                    @if($application->rejection_reason)
                                        Alasan: {{ $application->rejection_reason }}
                                    @endif
                                </div>
                            @elseif($sellerRevoked)
                                <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-xs text-red-700 mb-5 text-left">
                                    <i class="fa-solid fa-ban mr-1"></i>
                                    <b>Akses Penjual (Seller) Anda telah dicabut oleh Admin.</b>
                                </div>
                            @endif

                            <a href="{{ route('seller.apply') }}" class="inline-block bg-gold text-white text-sm font-semibold px-6 py-2.5 rounded-lg transition">
                                {{ $application?->status === 'REJECTED' ? 'Ajukan Ulang Jadi Penjual (Seller)' : 'Daftar Jadi Penjual (Seller)' }}
                            </a>
                        </div>
                    @endif
                </section>
            @endif
        @else
            <!-- GUEST: AJAKAN MASUK / DAFTAR UNTUK PENJUAL -->
            <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-8 text-center">
                <div class="w-14 h-14 bg-amber-50 text-gold rounded-full flex items-center justify-center mx-auto mb-4 text-xl">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Ingin Mendaftarkan Properti Anda di SafeAsset?</h2>
                <p class="text-sm text-gray-500 max-w-2xl mx-auto mb-6">
                    Masuk ke akun Anda atau daftar akun baru, selesaikan verifikasi Seller (KYC), lalu unggah data properti, file sertifikat, dan foto properti langsung dari halaman ini.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('auth.form') }}" class="bg-gold text-white text-sm font-semibold px-6 py-2.5 rounded-lg transition">
                        Masuk / Daftar untuk Upload Properti
                    </a>
                    <a href="{{ route('properties.catalog') }}" class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold px-6 py-2.5 rounded-lg transition">
                        Lihat Properti Tersedia
                    </a>
                </div>
            </section>
        @endauth

        <!-- PANDUAN & PERSYARATAN UPLOAD PROPERTI -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="text-gold text-xl mb-3"><i class="fa-solid fa-images"></i></div>
                <h3 class="font-bold text-sm text-gray-800 mb-1">Data &amp; Foto Properti</h3>
                <p class="text-xs text-gray-500 leading-relaxed">
                    Siapkan judul, harga, kota/kecamatan, alamat lengkap (dienkripsi di database), serta 1–5 foto properti berformat JPG/PNG (maks 5 MB/foto).
                </p>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="text-gray-800 text-xl mb-3"><i class="fa-solid fa-file-contract"></i></div>
                <h3 class="font-bold text-sm text-gray-800 mb-1">Sertifikat Privat &amp; Anti-Duplikat</h3>
                <p class="text-xs text-gray-500 leading-relaxed">
                    Unggah file sertifikat PDF/JPG/PNG (maks 5 MB) ke storage privat dan masukkan nomor sertifikat untuk pengecekan duplikat HMAC.
                </p>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="text-gold text-xl mb-3"><i class="fa-solid fa-user-check"></i></div>
                <h3 class="font-bold text-sm text-gray-800 mb-1">Verifikasi Agent &amp; Escrow</h3>
                <p class="text-xs text-gray-500 leading-relaxed">
                    Pilih agent resmi untuk memverifikasi listing Anda sebelum tayang serta mendampingi proses negosiasi hingga transaksi Escrow.
                </p>
            </div>
        </section>

    </main>

    @include('partials.public-footer')

</body>
</html>
