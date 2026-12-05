@extends('layouts.app')

@section('title', 'Dashboard Admin - SafeAsset')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-navy-dark">Dashboard Admin</h1>
        <p class="text-gray-600">Ringkasan sistem SafeAsset.</p>
    </div>

    <!-- Statistik Utama -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500 uppercase font-semibold mb-1">Total Pengguna</p>
            <h3 class="text-2xl font-bold text-navy-dark">{{ $userStats['total'] ?? 0 }}</h3>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500 uppercase font-semibold mb-1">Aktif</p>
            <h3 class="text-2xl font-bold text-green-600">{{ $userStats['active'] ?? 0 }}</h3>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500 uppercase font-semibold mb-1">Pending Email</p>
            <h3 class="text-2xl font-bold text-yellow-600">{{ $userStats['pending'] ?? 0 }}</h3>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500 uppercase font-semibold mb-1">Suspended</p>
            <h3 class="text-2xl font-bold text-red-600">{{ $userStats['suspended'] ?? 0 }}</h3>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Audit Log Terbaru -->
        <div class="lg:col-span-2 bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-navy-dark">Audit Log Terbaru</h2>
                <a href="{{ route('admin.audit.log') }}" class="text-sm text-[#9a6b4c] hover:text-[#82583d]">Lihat Semua →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-gray-500 font-semibold">Waktu</th>
                            <th class="px-4 py-3 text-left text-gray-500 font-semibold">Aktor</th>
                            <th class="px-4 py-3 text-left text-gray-500 font-semibold">Aksi</th>
                            <th class="px-4 py-3 text-left text-gray-500 font-semibold">Target</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($recentLogs as $log)
                            <tr>
                                <td class="px-4 py-3 text-gray-600">{{ $log->created_at->format('d M Y, H:i') }}</td>
                                <td class="px-4 py-3 font-medium text-navy-dark">{{ optional($log->user)->username ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-800">{{ $log->action_name ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-500">{{ optional($log->target_type) ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-gray-400">Belum ada aktivitas audit.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sidebar Statistik -->
        <div class="space-y-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
                <h2 class="text-lg font-bold text-navy-dark mb-4">Distribusi Role</h2>
                @if($roleStats->isNotEmpty())
                    <div class="space-y-3">
                        @foreach($roleStats as $role)
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-700">{{ ucfirst(strtolower($role->role_name)) }}</span>
                                <span class="text-sm font-bold text-navy-dark">{{ $role->total }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">Belum ada data role.</p>
                @endif
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
                <h2 class="text-lg font-bold text-navy-dark mb-4">Statistik Properti</h2>
                @if($propertyStats->isNotEmpty())
                    <div class="space-y-3">
                        @foreach($propertyStats as $p)
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-700">{{ ucfirst(strtolower($p->status)) }}</span>
                                <span class="text-sm font-bold text-navy-dark">{{ $p->total }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">Belum ada data properti.</p>
                @endif
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
                <h2 class="text-lg font-bold text-navy-dark mb-4">Statistik Transaksi</h2>
                @if($transactionStats->isNotEmpty())
                    <div class="space-y-3">
                        @foreach($transactionStats as $t)
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-700">{{ ucfirst(strtolower($t->status)) }}</span>
                                <span class="text-sm font-bold text-navy-dark">{{ $t->total }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">Belum ada data transaksi.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
