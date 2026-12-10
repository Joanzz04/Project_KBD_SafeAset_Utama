<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Syarat &amp; Ketentuan Penjual - SafeAsset</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-800 font-sans min-h-screen flex flex-col justify-between">

    <nav class="bg-[#0f172a] text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
        <a href="{{ route('home') }}" class="flex items-center space-x-3">
            <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto object-contain">
            <span class="text-xl font-bold tracking-wider">Safe<span class="font-light text-gray-300">Asset</span></span>
        </a>
        <a href="{{ auth()->check() ? route('seller.apply') : route('home') }}" class="text-sm text-gray-300 hover:text-white transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> {{ auth()->check() ? 'Kembali ke Pengajuan' : 'Kembali ke Beranda' }}
        </a>
    </nav>

    <main class="max-w-3xl w-full mx-auto px-6 py-10">
        <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
            <div class="bg-[#1e293b] text-white p-6">
                <h1 class="text-xl font-bold">Syarat &amp; Ketentuan Penjual</h1>
                <p class="text-sm text-gray-300 mt-1">Harap baca seluruhnya sebelum mengajukan diri sebagai Penjual.</p>
            </div>
            <div class="p-6">
                @include('partials.seller-terms')
            </div>
        </div>
    </main>

    <footer class="bg-[#0f172a] text-gray-400 text-center py-4 text-xs">
        &copy; 2026 SafeAsset Protocol. All rights reserved.
    </footer>
</body>
</html>
