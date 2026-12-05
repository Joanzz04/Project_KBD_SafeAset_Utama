<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Notifikasi</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy { background-color: #1e293b; }
        .bg-navy-dark { background-color: #0f172a; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans min-h-screen flex flex-col justify-between">

    <!-- NAVBAR -->
    <nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
        <a href="{{ route('home') }}" class="flex items-center space-x-3">
            <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-12 w-auto object-contain">
            <div>
                <span class="text-xl font-bold tracking-wider text-white">Safe<span class="font-light text-gray-300">Asset</span></span>
                <p class="text-[10px] text-gray-400 -mt-1">Your Trusted Property Partner</p>
            </div>
        </a>
        <div class="flex items-center space-x-4">
            <a href="{{ route('profile') }}" class="text-sm text-gray-300 hover:text-white transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Profil
            </a>
            @include('partials.notification-bell')
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
            </form>
        </div>
    </nav>

    <main class="max-w-2xl w-full mx-auto px-6 py-10">
        <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
            <div class="bg-navy text-white p-6 flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-bold">Notifikasi</h1>
                    <p class="text-sm text-gray-300 mt-1">Kabar terbaru tentang akun dan listing Anda.</p>
                </div>
                @if(auth()->user()->unreadNotifications()->exists())
                    <form action="{{ route('notifications.read-all') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs bg-white/10 hover:bg-white/20 text-white px-3 py-2 rounded transition">
                            Tandai semua dibaca
                        </button>
                    </form>
                @endif
            </div>

            @php
                $levelStyle = [
                    'success' => ['fa-circle-check', 'text-green-600'],
                    'danger'  => ['fa-circle-xmark', 'text-red-600'],
                    'warning' => ['fa-triangle-exclamation', 'text-amber-600'],
                    'info'    => ['fa-circle-info', 'text-blue-600'],
                ];
            @endphp

            <div>
                @forelse($notifications as $n)
                    @php $s = $levelStyle[$n->data['level'] ?? 'info'] ?? $levelStyle['info']; @endphp
                    <a href="{{ route('notifications.open', $n->id) }}"
                       class="flex items-start space-x-4 px-6 py-4 border-b border-gray-100 hover:bg-gray-50 {{ $n->read_at ? '' : 'bg-amber-50' }}">
                        <i class="fa-solid {{ $s[0] }} {{ $s[1] }} text-lg mt-0.5"></i>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between space-x-3">
                                <p class="text-sm {{ $n->read_at ? 'font-medium' : 'font-bold' }} text-gray-900">{{ $n->data['title'] ?? 'Notifikasi' }}</p>
                                <span class="text-[11px] text-gray-400 whitespace-nowrap">{{ $n->created_at->locale('id')->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm text-gray-600 mt-1 break-words">{{ $n->data['message'] ?? '' }}</p>
                        </div>
                        @unless($n->read_at)
                            <span class="w-2 h-2 rounded-full bg-red-500 mt-2"></span>
                        @endunless
                    </a>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-gray-500">Belum ada notifikasi.</p>
                @endforelse
            </div>

            @if($notifications->hasPages())
                <div class="p-4">{{ $notifications->links() }}</div>
            @endif
        </div>
    </main>

    <footer class="bg-navy-dark text-gray-400 text-center py-4 text-xs">
        &copy; 2026 SafeAsset Protocol. All rights reserved.
    </footer>
</body>
</html>
