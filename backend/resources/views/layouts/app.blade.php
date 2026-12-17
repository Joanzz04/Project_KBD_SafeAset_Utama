<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SafeAsset')</title>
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
<body class="bg-gray-50 font-sans flex flex-col min-h-screen">

    <!-- NAVBAR terpadu: otomatis sesuai role (admin, agent, seller, buyer, tamu) -->
    @include('partials.main-nav')

    <!-- Notifikasi Flash -->
    @if(session('success'))
        <div id="flash-alert" class="bg-green-600 text-white text-center py-2.5 text-sm font-medium transition-opacity duration-500 ease-out">
            {{ session('success') }}
        </div>
        <script>
            setTimeout(() => {
                const alertBox = document.getElementById('flash-alert');
                if (alertBox) {
                    alertBox.style.opacity = '0';
                    setTimeout(() => alertBox.remove(), 500);
                }
            }, 3000);
        </script>
    @endif

    @if(session('error'))
        <div class="bg-red-600 text-white text-center py-2.5 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 text-sm max-w-4xl mx-auto mt-4 rounded">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
            </ul>
        </div>
    @endif

    <!-- KONTEN UTAMA -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-6 py-8">
        @yield('content')
    </main>

    <!-- FOOTER -->
    <!-- FOOTER RESPONSIVE -->
    <footer class="bg-[#0f172a] text-gray-400 text-xs py-6 mt-auto w-full border-t border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
        
        <!-- KIRI: Brand & Console -->
        <p class="flex items-center">
            <i class="fa-solid fa-shield-alt mr-2 text-gray-500 text-sm"></i>
            <span>
                SafeAsset Protocol 
                @auth
                    — {{ auth()->user()->isAdmin() ? 'Admin' : (auth()->user()->isAgent() ? 'Agent' : (auth()->user()->isSeller() ? 'Seller' : 'Buyer')) }} Console
                @endauth
            </span>
        </p>

        <!-- KANAN: Copyright -->
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
        
    </div>
</footer>

</body>
</html>
