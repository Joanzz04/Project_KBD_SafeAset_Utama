@extends('layouts.app')

@section('title', 'Dashboard Agent')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-dark">Dashboard Agent</h1>
            <p class="text-gray-500 text-sm">Ringkasan antrean listing dan transaksi yang Anda tangani.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase">Antrean Listing</span>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ $pendingCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Menunggu validasi</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <span class="text-xs font-semibold text-gray-500 uppercase">Transaksi Saya</span>
            <p class="text-3xl font-bold text-navy-dark mt-2">{{ $myTransactions }}</p>
            <p class="text-xs text-gray-500 mt-1">Transaksi yang didampingi</p>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-navy-dark">Validasi Listing</h2>
                <div class="w-10 h-10 rounded-full bg-blue-50 flex items-center justify-center">
                    <i class="fa-solid fa-clipboard-check text-blue-600"></i>
                </div>
            </div>
            <p class="text-gray-500 text-sm mb-6 leading-relaxed">Tugas Anda adalah memeriksa keaslian sertifikat properti yang diunggah oleh Penjual sebelum properti tersebut tayang di katalog publik.</p>
            <a href="{{ route('agent.listings') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold transition">Lihat Antrean Listing</a>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-navy-dark">Transaksi Saya</h2>
                <div class="w-10 h-10 rounded-full bg-amber-50 flex items-center justify-center">
                    <i class="fa-solid fa-handshake text-gold"></i>
                </div>
            </div>
            <p class="text-gray-500 text-sm mb-6 leading-relaxed">Daftar transaksi jual-beli properti yang sedang Anda dampingi sebagai agen resmi. Pastikan semua dokumen sudah sesuai sebelum dana dilepas.</p>
            <a href="{{ route('agent.transactions') }}" class="inline-block bg-gold hover:bg-[#82583d] text-white px-5 py-2.5 rounded-lg text-sm font-semibold transition">Lihat Transaksi</a>
        </div>
    </div>
@endsection
