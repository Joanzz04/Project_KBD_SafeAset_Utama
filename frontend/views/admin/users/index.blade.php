<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Daftar Akun Terdaftar</title>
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
        <a href="{{ route('admin.account-requests.index') }}" class="text-gray-300 hover:text-white transition">Pengajuan Akun</a>
        <a href="{{ route('admin.password-resets.index') }}" class="text-gray-300 hover:text-white transition">Permintaan Reset</a>
        <a href="{{ route('admin.users.index') }}" class="text-white border-b-2 border-[#b58360] pb-1">Daftar Akun</a>
        <a href="{{ route('admin.audit.log') }}" class="text-gray-300 hover:text-white transition">Audit Log</a>
        <a href="{{ route('admin.agents.index') }}" class="text-gray-300 hover:text-white transition">Kelola Agent</a>
        <a href="{{ route('admin.properties') }}" class="text-gray-300 hover:text-white transition">Verifikasi Properti</a>
        <a href="{{ route('admin.seller-applications.index') }}" class="text-gray-300 hover:text-white transition">Verifikasi Seller</a>
        <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil Saya</a>
        <span class="text-xs bg-[#b58360] text-white px-2 py-1 rounded uppercase tracking-wide">Admin</span>
        @include('partials.notification-bell')
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
        </form>
    </div>
</nav>

<main class="max-w-7xl w-full mx-auto px-6 py-8 flex-1">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Daftar Akun Terdaftar</h1>
            <p class="text-gray-500 text-sm">Pantau seluruh pengguna terdaftar beserta role dan status akunnya.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-600 hover:text-navy-dark mt-3 sm:mt-0 inline-flex items-center">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Kembali ke Dashboard
        </a>
    </div>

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
    @if(session('temp_password'))
        <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-4 rounded mb-5 text-sm">
            <p class="font-semibold mb-1"><i class="fa-solid fa-key mr-1"></i> Sandi sementara untuk {{ session('temp_password_username') }}</p>
            <p class="font-mono text-lg bg-white border border-amber-300 rounded px-3 py-2 inline-block select-all">{{ session('temp_password') }}</p>
            <p class="text-xs text-amber-800 mt-2">Hanya tampil sekali. Sampaikan lewat kanal aman; pengguna wajib mengganti sandi saat login.</p>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded mb-5 text-sm">
            @foreach($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- RINGKASAN STAT -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <span class="text-xs font-semibold text-gray-500 uppercase">Total Akun</span>
            <p class="text-2xl font-bold text-navy-dark mt-1">{{ number_format($stats['total']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <span class="text-xs font-semibold text-gray-500 uppercase">Akun Aktif</span>
            <p class="text-2xl font-bold text-green-700 mt-1">{{ number_format($stats['active']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <span class="text-xs font-semibold text-gray-500 uppercase">Terkunci Sementara</span>
            <p class="text-2xl font-bold text-amber-700 mt-1">{{ number_format($stats['locked']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <span class="text-xs font-semibold text-gray-500 uppercase">Ditangguhkan</span>
            <p class="text-2xl font-bold text-red-700 mt-1">{{ number_format($stats['suspended']) }}</p>
        </div>
    </div>

    <!-- PINTASAN FILTER ROLE -->
    <div class="flex flex-wrap gap-2 mb-5">
        <a href="{{ route('admin.users.index', array_filter(['q' => $filters['q'], 'status' => $filters['status']])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ empty($filters['role']) ? 'bg-[#9a6b4c] text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100' }}">
            Semua Role ({{ number_format($stats['total']) }})
        </a>
        @foreach($roles as $roleName)
            <a href="{{ route('admin.users.index', array_filter(['q' => $filters['q'], 'role' => $roleName, 'status' => $filters['status']])) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $filters['role'] === $roleName ? 'bg-[#9a6b4c] text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100' }}">
                {{ $roleName }} ({{ number_format($roleCounts[$roleName] ?? 0) }})
            </a>
        @endforeach
    </div>

    <!-- FILTER & PENCARIAN -->
    <form method="GET" action="{{ route('admin.users.index') }}" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label for="filter-q" class="block text-xs font-semibold text-gray-600 mb-1">Cari Username / Email Lengkap / ID</label>
                <input id="filter-q" type="text" name="q" value="{{ $filters['q'] }}"
                       placeholder="Contoh: budi atau budi@gmail.com"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-[#b58360]">
            </div>
            <div>
                <label for="filter-role" class="block text-xs font-semibold text-gray-600 mb-1">Role Aktif</label>
                <select id="filter-role" name="role" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                    <option value="">-- Semua Role --</option>
                    @foreach($roles as $roleName)
                        <option value="{{ $roleName }}" {{ $filters['role'] === $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-status" class="block text-xs font-semibold text-gray-600 mb-1">Status Akun</label>
                <select id="filter-status" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                    <option value="">-- Semua Status --</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" {{ $filters['status'] === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex justify-end items-center gap-3 mt-4">
            <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-500 hover:text-gray-800 underline">Reset</a>
            <button type="submit" class="bg-[#b58360] hover:bg-[#9a6b4c] text-white font-semibold px-5 py-2 rounded-md text-sm transition flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass"></i> Cari &amp; Filter
            </button>
        </div>
    </form>

    <!-- TABEL AKUN -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($users->isEmpty())
            <div class="p-12 text-center">
                <i class="fa-solid fa-users-slash text-5xl text-gray-300 mb-4"></i>
                <p class="text-gray-600 text-base font-medium">Tidak ada akun yang sesuai dengan filter.</p>
                @if(request()->hasAny(['q', 'role', 'status']))
                    <p class="text-gray-400 text-sm mt-1">
                        Coba ubah kata kunci atau <a href="{{ route('admin.users.index') }}" class="text-[#b58360] underline">reset filter</a>.
                    </p>
                @endif
            </div>
        @else
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-navy-dark">Semua Akun</h2>
                <span class="text-sm text-gray-500">Menampilkan {{ $users->count() }} dari {{ number_format($users->total()) }} akun</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 text-gray-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">ID</th>
                            <th class="px-5 py-3 font-semibold">Username</th>
                            <th class="px-5 py-3 font-semibold">Email &amp; Telepon</th>
                            <th class="px-5 py-3 font-semibold">Role</th>
                            <th class="px-5 py-3 font-semibold">Status Akun</th>
                            <th class="px-5 py-3 font-semibold whitespace-nowrap">Terdaftar Pada</th>
                            <th class="px-5 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $account)
                            @php
                                $isActiveSeller = $account->roles->contains(
                                    fn ($r) => $r->role_name === 'SELLER' && ($r->pivot->status ?? 'ACTIVE') === 'ACTIVE'
                                );
                                $isRevokedSeller = ! $isActiveSeller && $account->roles->contains(
                                    fn ($r) => $r->role_name === 'SELLER' && ($r->pivot->status ?? null) === 'REVOKED'
                                );
                                $isActiveAgent = $account->roles->contains(
                                    fn ($r) => $r->role_name === 'AGENT' && ($r->pivot->status ?? 'ACTIVE') === 'ACTIVE'
                                );
                                $isRevokedAgent = ! $isActiveAgent && $account->roles->contains(
                                    fn ($r) => $r->role_name === 'AGENT' && ($r->pivot->status ?? null) === 'REVOKED'
                                );
                                $agentListings = $agentWorkloads['listings'][$account->id] ?? 0;
                                $agentTransactions = $agentWorkloads['transactions'][$account->id] ?? 0;
                            @endphp
                            <tr class="border-b border-gray-100 hover:bg-gray-50 transition">
                                <td class="px-5 py-4 font-mono text-xs text-gray-500">#{{ $account->id }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-navy-dark">{{ $account->username }}</p>
                                    @if($account->must_change_password)
                                        <span class="inline-block mt-1 text-[10px] font-semibold bg-amber-100 text-amber-800 px-2 py-0.5 rounded">
                                            Wajib ganti password
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-gray-800">{{ $account->safe_email }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $account->safe_phone }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($account->roles as $r)
                                            @php
                                                $pivotActive = ($r->pivot->status ?? 'ACTIVE') === 'ACTIVE';
                                                $badgeClass = match($r->role_name) {
                                                    'ADMIN'  => 'bg-[#9a6b4c] text-white',
                                                    'AGENT'  => 'bg-blue-100 text-blue-800',
                                                    'SELLER' => 'bg-emerald-100 text-emerald-800',
                                                    default  => 'bg-gray-100 text-gray-700',
                                                };
                                                if (! $pivotActive) {
                                                    $badgeClass = 'bg-gray-100 text-gray-400 line-through';
                                                }
                                            @endphp
                                            <span class="px-2.5 py-0.5 rounded text-xs font-semibold {{ $badgeClass }}">
                                                {{ $r->role_name }}@if(! $pivotActive) ({{ $r->pivot->status }})@endif
                                            </span>
                                        @empty
                                            <span class="text-xs text-gray-400">Tanpa role</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    @if($account->status === 'ACTIVE')
                                        <span class="inline-block bg-green-100 text-green-700 px-2.5 py-1 rounded text-xs font-semibold">ACTIVE</span>
                                    @elseif($account->status === 'PENDING_EMAIL')
                                        <span class="inline-block bg-amber-100 text-amber-800 px-2.5 py-1 rounded text-xs font-semibold">PENDING_EMAIL</span>
                                    @else
                                        <span class="inline-block bg-red-100 text-red-700 px-2.5 py-1 rounded text-xs font-semibold">{{ $account->status }}</span>
                                    @endif

                                    @if($account->is_locked)
                                        <span class="block mt-1 text-[11px] text-red-600 font-medium">
                                            <i class="fa-solid fa-lock mr-1"></i> Terkunci sementara
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-gray-600 whitespace-nowrap">
                                    {{ $account->created_at ? $account->created_at->locale('id')->translatedFormat('d F Y H:i').' WIB' : '-' }}
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <div class="flex flex-col items-end gap-2">
                                        @unless($account->id === auth()->id())
                                            <form method="POST" action="{{ route('admin.users.reset-password', $account) }}"
                                                  onsubmit="return confirm('Reset kata sandi {{ $account->username }}? Sandi lama langsung tidak berlaku dan sesi aktifnya diputus.')">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center bg-[#1e293b] hover:bg-[#0f172a] text-white text-xs font-semibold px-3 py-1.5 rounded transition">
                                                    <i class="fa-solid fa-key mr-1.5"></i> Reset Sandi
                                                </button>
                                            </form>
                                        @endunless
                                    @if($isActiveSeller)
                                        <button type="button"
                                                onclick="openRevokeModal(this)"
                                                data-action="{{ route('admin.users.revoke-seller', $account) }}"
                                                data-user-id="{{ $account->id }}"
                                                data-username="{{ $account->username }}"
                                                class="inline-flex items-center bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded transition">
                                            <i class="fa-solid fa-user-slash mr-1.5"></i> Cabut Role Seller
                                        </button>
                                    @elseif($isRevokedSeller)
                                        <span class="inline-block bg-gray-100 text-gray-500 px-2.5 py-1 rounded text-xs font-medium">
                                            Seller dicabut
                                        </span>
                                    @elseif($isActiveAgent && (int) $account->id !== (int) auth()->id())
                                        <button type="button"
                                                onclick="openDeleteAgentModal(this)"
                                                data-action="{{ route('admin.agents.destroy', $account) }}"
                                                data-user-id="{{ $account->id }}"
                                                data-username="{{ $account->username }}"
                                                data-listings="{{ $agentListings }}"
                                                data-transactions="{{ $agentTransactions }}"
                                                class="inline-flex items-center bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded transition">
                                            <i class="fa-solid fa-trash-can mr-1.5"></i> Hapus Agent
                                        </button>
                                    @elseif($isRevokedAgent)
                                        <span class="inline-block bg-gray-100 text-gray-500 px-2.5 py-1 rounded text-xs font-medium">
                                            Agent nonaktif
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($users->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $users->links() }}
                </div>
            @endif
        @endif
    </div>

</main>

<!-- MODAL CABUT ROLE SELLER -->
<div id="revoke-seller-modal" class="fixed inset-0 z-50 {{ old('revoke_user_id') ? 'flex' : 'hidden' }} items-center justify-center bg-black/50 px-4">
    <div class="bg-white rounded-xl shadow-xl border border-gray-200 max-w-md w-full overflow-hidden">
        <div class="bg-navy-dark text-white px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-bold">
                <i class="fa-solid fa-triangle-exclamation text-amber-400 mr-2"></i>
                Cabut Role Penjual (Seller)
            </h3>
            <button type="button" onclick="closeRevokeModal()" class="text-gray-400 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="revoke-seller-form" method="POST" action="{{ old('revoke_action', '#') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="revoke_user_id" id="revoke-user-id-input" value="{{ old('revoke_user_id') }}">
            <input type="hidden" name="revoke_username" id="revoke-username-input" value="{{ old('revoke_username') }}">
            <input type="hidden" name="revoke_action" id="revoke-action-input" value="{{ old('revoke_action') }}">

            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-xs text-red-900">
                Anda akan mencabut akses Penjual untuk akun <b id="revoke-target-username">{{ old('revoke_username', '-') }}</b>.
                Status role <b>SELLER</b> akan diubah menjadi <b>REVOKED</b> dan dicatat ke Audit Log.
            </div>

            <div>
                <label for="revoke-reason" class="block text-xs font-semibold text-gray-700 mb-1">
                    Alasan Pelanggaran / Pencabutan <span class="text-red-600">*</span>
                </label>
                <textarea id="revoke-reason" name="reason" rows="3" minlength="10" maxlength="500" required
                          placeholder="Contoh: Mengunggah dokumen palsu / melakukan pelanggaran syarat & ketentuan SafeAsset."
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400">{{ old('reason') }}</textarea>
                @error('reason')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-start gap-2.5 text-xs text-gray-700 bg-gray-50 border border-gray-200 rounded-lg p-3 cursor-pointer">
                <input type="checkbox" name="deactivate_listings" value="1" {{ old('deactivate_listings') ? 'checked' : '' }}
                       class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                <span>
                    Sekaligus nonaktifkan listing properti milik penjual ini yang berstatus <b>AVAILABLE</b> atau <b>PENDING_REVIEW</b>.
                </span>
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeRevokeModal()"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg transition">
                    Cabut Role Seller
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRevokeModal(button) {
        const action   = button.dataset.action;
        const userId   = button.dataset.userId;
        const username = button.dataset.username;

        document.getElementById('revoke-seller-form').action = action;
        document.getElementById('revoke-user-id-input').value = userId;
        document.getElementById('revoke-username-input').value = username;
        document.getElementById('revoke-action-input').value = action;
        document.getElementById('revoke-target-username').textContent = username;

        const modal = document.getElementById('revoke-seller-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeRevokeModal() {
        const modal = document.getElementById('revoke-seller-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>

@include('partials.delete-agent-modal', ['replacementAgents' => $replacementAgents])

<footer class="bg-navy-dark text-gray-400 text-xs py-6 mt-10 border-t border-gray-700">
    <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between">
        <p><i class="fa-solid fa-shield-alt mr-1"></i> SafeAsset Protocol — Manajemen Akun</p>
        <p>&copy; {{ date('Y') }} SafeAsset. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
