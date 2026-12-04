@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Dashboard Admin</h1>
            <p class="text-gray-500 text-sm">Ringkasan pengguna, role, properti, transaksi, dan aktivitas audit.</p>
        </div>
        <div class="text-sm text-gray-500 mt-2 sm:mt-0">
            <i class="fa-solid fa-clock mr-1"></i> {{ now()->format('Y-m-d H:i:s') }}
        </div>
    </div>

    <!-- KARTU STATISTIK UTAMA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase">Total Pengguna</span>
                <i class="fa-solid fa-users text-[#b58360]"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ \App\Models\User::count() }}</p>
            <p class="text-xs text-gray-500 mt-1">
                {{ \App\Models\User::where('status', 'ACTIVE')->count() }} aktif
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase">Total Agent</span>
                <i class="fa-solid fa-user-tie text-[#b58360]"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">
                {{ \App\Models\User::whereHas('roles', fn($q) => $q->where('role_name', 'AGENT'))->count() }}
            </p>
            <p class="text-xs text-gray-500 mt-1">Agent Resmi</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase">Properti</span>
                <i class="fa-solid fa-house text-[#b58360]"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ \Illuminate\Support\Facades\DB::table('properties')->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Listing terdaftar</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase">Transaksi</span>
                <i class="fa-solid fa-handshake text-[#b58360]"></i>
            </div>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ \Illuminate\Support\Facades\DB::table('transactions')->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Total transaksi</p>
        </div>
    </div>

    <!-- AKSI PINTASAN -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">
        <h2 class="text-lg font-bold text-navy-dark mb-4">Pintasan Menu</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.agents.index') }}" class="bg-[#b58360] hover:bg-[#9a6b4c] text-white text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-users mr-1"></i> Kelola Akun Agent
            </a>
            <a href="{{ route('profile') }}" class="bg-[#e2dacb] hover:bg-[#d4c8b4] text-gray-900 text-sm font-semibold px-4 py-2 rounded transition">
                <i class="fa-solid fa-user-circle mr-1"></i> Profil Saya
            </a>
        </div>
    </div>
@endsection