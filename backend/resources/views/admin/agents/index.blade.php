@extends('layouts.app')

@section('title', 'Kelola Agent')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-navy-dark">Kelola Agent</h1>
        <a href="{{ route('admin.agents.create') }}" class="bg-gold hover:bg-[#82583d] text-white px-4 py-2 rounded-lg font-semibold text-sm transition">
            <i class="fa-solid fa-plus mr-1"></i> Buat Agent Baru
        </a>
    </div>

    @if(session('temp_password'))
        <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mb-6 shadow-sm">
            <h3 class="font-bold text-lg mb-2"><i class="fa-solid fa-key mr-2"></i>Akun Agent Berhasil Dibuat!</h3>
            <p>Username: <strong class="bg-white px-2 py-1 rounded border">{{ session('agent_username') }}</strong></p>
            <p class="mt-1 mb-2">Password Sementara: <strong class="text-xl bg-white px-2 py-1 rounded border tracking-wider">{{ session('temp_password') }}</strong></p>
            <p class="text-xs text-red-600 font-bold mt-2"><i class="fa-solid fa-triangle-exclamation"></i> Catat password ini. Hanya ditampilkan sekali.</p>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-4 font-semibold">ID</th>
                    <th class="px-6 py-4 font-semibold">Username</th>
                    <th class="px-6 py-4 font-semibold">Email</th>
                    <th class="px-6 py-4 font-semibold">Status Akun</th>
                    <th class="px-6 py-4 font-semibold">Tugas Aktif</th>
                    <th class="px-6 py-4 font-semibold">Dibuat Pada</th>
                    <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agents as $a)
                @php
                    $agentListings = $agentWorkloads['listings'][$a->id] ?? 0;
                    $agentTransactions = $agentWorkloads['transactions'][$a->id] ?? 0;
                @endphp
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition">
                    <td class="px-6 py-4 font-mono text-xs text-gray-500">#{{ $a->id }}</td>
                    <td class="px-6 py-4 font-bold text-navy-dark">{{ $a->username }}</td>
                    <td class="px-6 py-4 text-gray-600">{{ $a->safe_email ?? $a->email }}</td>
                    <td class="px-6 py-4">
                        <span class="bg-green-100 text-green-700 px-2.5 py-1 rounded text-xs font-semibold">{{ $a->status }}</span>
                    </td>
                    <td class="px-6 py-4 text-xs text-gray-600">
                        @if($agentListings > 0 || $agentTransactions > 0)
                            <span>{{ $agentListings }} listing &middot; {{ $agentTransactions }} transaksi</span>
                        @else
                            <span class="text-gray-400">Tidak ada</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-gray-500">{{ $a->created_at ? $a->created_at->format('d M Y') : '-' }}</td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        @if((int) $a->id !== (int) auth()->id())
                            <button type="button"
                                    onclick="openDeleteAgentModal(this)"
                                    data-action="{{ route('admin.agents.destroy', $a) }}"
                                    data-user-id="{{ $a->id }}"
                                    data-username="{{ $a->username }}"
                                    data-listings="{{ $agentListings }}"
                                    data-transactions="{{ $agentTransactions }}"
                                    class="inline-flex items-center bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded transition">
                                <i class="fa-solid fa-trash-can mr-1.5"></i> Hapus Akun
                            </button>
                        @else
                            <span class="text-xs text-gray-400">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-10 text-center text-gray-400">
                        <i class="fa-solid fa-users-slash text-3xl mb-3"></i>
                        <p>Belum ada akun Agent aktif yang terdaftar.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div class="mt-4">
        {{ $agents->links() }}
    </div>

    @include('partials.delete-agent-modal', ['replacementAgents' => $replacementAgents])
@endsection