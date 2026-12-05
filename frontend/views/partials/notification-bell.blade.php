{{-- Lonceng notifikasi untuk navbar. Pakai: @include('partials.notification-bell') --}}
@auth
    @php
        $bellStyle = [
            'success' => ['fa-circle-check', 'text-green-600'],
            'danger'  => ['fa-circle-xmark', 'text-red-600'],
            'warning' => ['fa-triangle-exclamation', 'text-amber-600'],
            'info'    => ['fa-circle-info', 'text-blue-600'],
        ];
    @endphp
    <div class="relative inline-block" id="notif-wrap">
        <button type="button" id="notif-btn" class="relative text-gray-300 hover:text-white transition px-1"
                aria-label="Notifikasi" aria-haspopup="true" aria-expanded="false">
            <i class="fa-regular fa-bell text-lg"></i>
            @if($bellUnread > 0)
                <span class="absolute -top-2 -right-2 bg-red-600 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">
                    {{ $bellUnread > 99 ? '99+' : $bellUnread }}
                </span>
            @endif
        </button>

        <div id="notif-panel" class="hidden absolute right-0 mt-3 w-80 bg-white text-gray-800 rounded-lg shadow-xl border border-gray-200 z-50 text-left">
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-200">
                <span class="font-bold text-sm">Notifikasi</span>
                @if($bellUnread > 0)
                    <form action="{{ route('notifications.read-all') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs text-[#9a6b4c] font-semibold hover:underline">Tandai semua dibaca</button>
                    </form>
                @endif
            </div>

            <div class="max-h-80 overflow-y-auto">
                @forelse($bellItems as $n)
                    @php $s = $bellStyle[$n->data['level'] ?? 'info'] ?? $bellStyle['info']; @endphp
                    <a href="{{ route('notifications.open', $n->id) }}"
                       class="flex items-start space-x-3 px-4 py-3 border-b border-gray-100 hover:bg-gray-50 {{ $n->read_at ? '' : 'bg-amber-50' }}">
                        <i class="fa-solid {{ $s[0] }} {{ $s[1] }} mt-0.5"></i>
                        <div class="min-w-0">
                            <p class="text-sm {{ $n->read_at ? 'font-medium' : 'font-bold' }} text-gray-900">{{ $n->data['title'] ?? 'Notifikasi' }}</p>
                            <p class="text-xs text-gray-600 mt-0.5 break-words">{{ \Illuminate\Support\Str::limit($n->data['message'] ?? '', 90) }}</p>
                            <p class="text-[10px] text-gray-400 mt-1">{{ $n->created_at->locale('id')->diffForHumans() }}</p>
                        </div>
                    </a>
                @empty
                    <p class="px-4 py-8 text-center text-sm text-gray-500">Belum ada notifikasi.</p>
                @endforelse
            </div>

            <a href="{{ route('notifications.index') }}" class="block text-center text-xs font-semibold text-[#9a6b4c] py-3 hover:bg-gray-50 rounded-b-lg">
                Lihat semua notifikasi
            </a>
        </div>
    </div>

    <script>
        (function () {
            var btn = document.getElementById('notif-btn');
            var panel = document.getElementById('notif-panel');
            if (!btn || !panel) return;

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var hidden = panel.classList.toggle('hidden');
                btn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
            });
            document.addEventListener('click', function (e) {
                if (!panel.contains(e.target)) {
                    panel.classList.add('hidden');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    panel.classList.add('hidden');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        })();
    </script>
@endauth
