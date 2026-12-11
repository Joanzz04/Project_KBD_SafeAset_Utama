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
<body class="bg-gray-50 font-sans flex flex-col min-h-screen">

    @include('partials.main-nav')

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

    <!-- FOOTER RESPONSIVE -->
    <footer class="bg-[#0f172a] text-gray-400 text-xs py-6 mt-auto w-full border-t border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
        
        <!-- KIRI: Brand & Console -->
        <p class="flex items-center">
            <i class="fa-solid fa-shield-alt mr-2 text-gray-500 text-sm"></i>
            <span>
                SafeAsset Protocol 
                @auth
                    — {{ auth()->user()->isAgent() ? 'Agent' : (auth()->user()->isSeller() ? 'Seller' : 'Buyer') }} Console
                @endauth
            </span>
        </p>

        <!-- KANAN: Copyright -->
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
        
    </div>
    </footer>
</body>
</html>
