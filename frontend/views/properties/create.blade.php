<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Tambah Properti</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy-dark { background-color: #0f172a; }
        .bg-gold { background-color: #9a6b4c; }
        .bg-gold:hover { background-color: #82583d; }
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
        <a href="{{ route('properties.index') }}" class="text-gray-300 hover:text-white transition">Listing Saya</a>
        <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil</a>
        @include('partials.notification-bell')
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
        </form>
    </div>
</nav>

<main class="max-w-3xl mx-auto px-6 py-10">

    <div class="mb-6">
        <a href="{{ route('properties.index') }}" class="text-sm text-gray-500 hover:text-[#9a6b4c]">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Listing Saya
        </a>
        <h1 class="text-2xl font-bold text-navy-dark mt-2">Tambah Properti</h1>
        <p class="text-gray-500 text-sm mt-1">
            Listing akan berstatus <b>Menunggu Verifikasi</b> sampai admin memeriksa sertifikat.
        </p>
    </div>

    @include('properties._form', ['agents' => $agents])
</main>

</body>
</html>
