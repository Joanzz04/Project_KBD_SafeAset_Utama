@extends('layouts.app')

@section('title', 'Transaksi Saya')

@section('content')
    <h1 class="text-2xl font-bold text-navy-dark mb-6">Transaksi yang Saya Tangani</h1>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center text-gray-500">
        <i class="fa-solid fa-handshake text-4xl mb-3 text-gray-300"></i>
        <p>Belum ada transaksi berjalan saat ini.</p>
    </div>
@endsection