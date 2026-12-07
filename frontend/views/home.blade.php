<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Protect Your Future</title>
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
<body class="bg-gray-50 text-gray-800 font-sans">

    <!-- NAVBAR -->
    @include('partials.public-nav', ['activeNav' => 'home'])

   <!-- NOTIFIKASI BERHASIL LOGIN/DAFTAR (Otomatis hilang dalam 3 detik) -->
    @if(session('success'))
        <div id="flash-alert" class="bg-green-600 text-white text-center py-2.5 text-sm font-medium transition-opacity duration-500 ease-out">
            {{ session('success') }}
        </div>
        <script>
            setTimeout(() => {
                const alertBox = document.getElementById('flash-alert');
                if (alertBox) {
                    alertBox.style.opacity = '0'; // Efek memudar halus
                    setTimeout(() => alertBox.remove(), 500); // Hapus elemen setelah memudar
                }
            }, 3000); // 3000 ms = 3 detik
        </script>
    @endif

    <!-- HERO SECTION -->
    <section class="bg-navy text-white pt-16 pb-20 px-4 text-center">
        <div class="max-w-3xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold leading-tight mb-4">
                Protect Your Future.<br>Invest in Secure Properties.
            </h1>
            <p class="text-gray-300 text-base md:text-lg mb-10 max-w-2xl mx-auto">
                Browse curated, vetted real estate opportunities with advanced security and transparent ownership.
            </p>

            <!-- Search Bar -->
            <form action="{{ route('properties.catalog') }}" method="GET" class="bg-white rounded-lg p-2 flex flex-col md:flex-row items-center shadow-lg max-w-3xl mx-auto text-gray-700">
                <div class="flex items-center px-4 py-2 w-full md:w-1/3 border-b md:border-b-0 md:border-r border-gray-200">
                    <i class="fa-solid fa-tags text-gray-400 mr-3"></i>
                    <select name="price_range" class="w-full bg-transparent focus:outline-none text-sm">
                        <option value="">Semua Harga</option>
                        <option value="under_500m">&lt; Rp 500 Juta</option>
                        <option value="500m_1b">Rp 500 Juta - Rp 1 M</option>
                        <option value="1b_3b">Rp 1 M - Rp 3 M</option>
                        <option value="above_3b">&gt; Rp 3 M</option>
                    </select>
                </div>
                <div class="flex items-center px-4 py-2 w-full md:w-1/3">
                    <i class="fa-solid fa-location-dot text-gray-400 mr-3"></i>
                    <input type="text" name="location" placeholder="Location (City / District)" class="w-full focus:outline-none text-sm">
                </div>
                <div class="w-full md:w-1/3 p-1">
                    <button type="submit" class="w-full bg-gold text-white font-semibold py-2.5 px-6 rounded text-sm transition">
                        Find Safe Properties
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- FEATURED SECURE LISTINGS -->
    <section id="listings" class="max-w-6xl mx-auto px-6 py-16">
        <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-2">
            <h2 class="text-2xl font-bold text-gray-800">Featured Secure Listings</h2>
            <div class="flex items-center space-x-4">
                <span class="text-xs text-gray-500 flex items-center">
                    <i class="fa-solid fa-shield-check text-gold mr-1"></i> Secured by Safe Asset Protocol
                </span>
                <a href="{{ route('properties.catalog') }}" class="text-xs font-semibold text-[#9a6b4c] hover:underline">
                    Lihat Semua Properti &rarr;
                </a>
            </div>
        </div>

        @if($properties->isEmpty())
            <!-- Tampilan Kosong (Empty State) -->
            <div class="bg-white border-2 border-dashed border-gray-300 rounded-xl p-12 text-center my-6">
                <div class="w-16 h-16 bg-gray-100 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-house-lock text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-700">Belum ada properti yang tersedia.</h3>
            </div>
        @else
            <!-- Jika nanti ada properti di database, otomatis tampil di sini -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($properties as $prop)
                    @include('partials.property-card', ['prop' => $prop])
                @endforeach
            </div>
        @endif
    </section>

    <!-- WHY SAFE ASSET SECTION -->
    <section id="why" class="max-w-6xl mx-auto px-6 py-10 border-t border-gray-200">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 items-start">
            <div>
                <h3 class="text-xl font-bold text-gray-800 mb-2">Why Safe Asset?</h3>
                <p class="text-xs text-gray-500 leading-relaxed">
                    Platform jual-beli properti dengan sistem rekening bersama (Escrow) dan verifikasi sertifikat berlapis.
                </p>
                <a href="{{ route('invest.property') }}" class="inline-block text-xs font-semibold text-[#9a6b4c] hover:underline mt-3">
                    Pelajari Invest Property &rarr;
                </a>
            </div>
            <div class="flex space-x-3">
                <div class="text-gold text-2xl mt-1"><i class="fa-solid fa-user-shield"></i></div>
                <div>
                    <h4 class="font-bold text-sm text-gray-800">Aman & Terlindungi</h4>
                    <p class="text-xs text-gray-500 mt-1">Dana ditahan di rekening Escrow hingga verifikasi dokumen selesai.</p>
                </div>
            </div>
            <div class="flex space-x-3">
                <div class="text-gray-700 text-2xl mt-1"><i class="fa-solid fa-circle-check"></i></div>
                <div>
                    <h4 class="font-bold text-sm text-gray-800">Verified Vetted</h4>
                    <p class="text-xs text-gray-500 mt-1">Setiap sertifikat properti dan identitas penjual diverifikasi secara ketat.</p>
                </div>
            </div>
            <div class="flex space-x-3">
                <div class="text-gold text-2xl mt-1"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                <div>
                    <h4 class="font-bold text-sm text-gray-800">Easy Investment</h4>
                    <p class="text-xs text-gray-500 mt-1">Proses negosiasi harga transparan didampingi oleh agen profesional.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    @include('partials.public-footer')

</body>
</html>
