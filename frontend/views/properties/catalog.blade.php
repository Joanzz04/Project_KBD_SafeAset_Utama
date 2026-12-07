<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties - SafeAsset</title>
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

    @include('partials.public-nav', ['activeNav' => 'properties'])

    <!-- HEADER BANNER -->
    <section class="bg-navy text-white py-12 px-6">
        <div class="max-w-6xl mx-auto flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-widest text-[#e2dacb] font-semibold mb-2">SafeAsset Catalog</p>
                <h1 class="text-3xl md:text-4xl font-bold">Daftar Properti Terverifikasi</h1>
                <p class="text-gray-300 text-sm mt-2 max-w-2xl">
                    Telusuri seluruh properti terverifikasi yang sedang tayang dan siap untuk diajukan penawaran secara aman.
                </p>
            </div>
            <span class="text-xs text-gray-300 flex items-center shrink-0">
                <i class="fa-solid fa-shield-check text-gold mr-1.5"></i> Secured by Safe Asset Protocol
            </span>
        </div>
    </section>

    <main class="max-w-6xl w-full mx-auto px-6 py-10 flex-1">

        @php
            $hasActiveFilter = $filters['q'] !== ''
                || $filters['location'] !== ''
                || $filters['city'] !== ''
                || $filters['price_range'] !== ''
                || $filters['sort'] !== 'latest';
        @endphp

        <!-- FILTER & PENCARIAN -->
        <form action="{{ route('properties.catalog') }}" method="GET"
              class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-2">
                <label for="filter-q" class="block text-xs font-semibold text-gray-600 mb-1">Kata Kunci</label>
                <input id="filter-q" type="text" name="q" value="{{ $filters['q'] }}"
                       placeholder="Cari judul atau deskripsi..."
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]">
            </div>

            <div>
                <label for="filter-location" class="block text-xs font-semibold text-gray-600 mb-1">Lokasi</label>
                <input id="filter-location" type="text" name="location" value="{{ $filters['location'] }}"
                       placeholder="Kota / Kecamatan"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]">
            </div>

            <div>
                <label for="filter-city" class="block text-xs font-semibold text-gray-600 mb-1">Kota</label>
                <select id="filter-city" name="city"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#b58360]">
                    <option value="">Semua Kota</option>
                    @foreach($cities as $city)
                        <option value="{{ $city }}" @selected($filters['city'] === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-price" class="block text-xs font-semibold text-gray-600 mb-1">Rentang Harga</label>
                <select id="filter-price" name="price_range"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#b58360]">
                    <option value="">Semua Harga</option>
                    <option value="under_500m" @selected($filters['price_range'] === 'under_500m')>&lt; Rp 500 Juta</option>
                    <option value="500m_1b" @selected($filters['price_range'] === '500m_1b')>Rp 500 Juta - Rp 1 M</option>
                    <option value="1b_3b" @selected($filters['price_range'] === '1b_3b')>Rp 1 M - Rp 3 M</option>
                    <option value="above_3b" @selected($filters['price_range'] === 'above_3b')>&gt; Rp 3 M</option>
                </select>
            </div>

            <div>
                <label for="filter-sort" class="block text-xs font-semibold text-gray-600 mb-1">Urutkan</label>
                <div class="flex gap-2">
                    <select id="filter-sort" name="sort"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#b58360]">
                        <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Harga Terendah</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Harga Tertinggi</option>
                    </select>
                    <button type="submit" class="bg-gold text-white text-sm font-semibold px-4 py-2 rounded-lg transition shrink-0">
                        Cari
                    </button>
                </div>
            </div>
        </form>

        <div class="flex items-center justify-between mb-6 text-xs text-gray-500">
            <span>Menampilkan <b>{{ number_format($properties->total()) }}</b> properti tersedia</span>
            @if($hasActiveFilter)
                <a href="{{ route('properties.catalog') }}" class="text-[#9a6b4c] font-semibold hover:underline">
                    Reset Filter
                </a>
            @endif
        </div>

        @if($properties->isEmpty())
            <div class="bg-white border-2 border-dashed border-gray-300 rounded-xl p-12 text-center my-4">
                <div class="w-16 h-16 bg-gray-100 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-house-lock text-2xl"></i>
                </div>
                @if($hasActiveFilter)
                    <h2 class="text-lg font-semibold text-gray-700 mb-1">Tidak ada properti yang cocok dengan pencarian Anda.</h2>
                    <a href="{{ route('properties.catalog') }}" class="inline-block text-sm font-semibold text-[#9a6b4c] hover:underline mt-2">
                        Reset Filter Pencarian
                    </a>
                @else
                    <h2 class="text-lg font-semibold text-gray-700">Belum ada properti yang tersedia.</h2>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($properties as $prop)
                    @include('partials.property-card', ['prop' => $prop])
                @endforeach
            </div>

            @if($properties->hasPages())
                <div class="mt-8">
                    {{ $properties->links() }}
                </div>
            @endif
        @endif

    </main>

    @include('partials.public-footer')

</body>
</html>
