@extends('layouts.app')

@section('title', 'Buat Agent Baru')

@section('content')
    <div class="max-w-xl mx-auto mt-6">
        <a href="{{ route('admin.agents.index') }}" class="text-gray-500 hover:text-navy-dark text-sm font-medium transition mb-4 inline-block">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Daftar Agent
        </a>

        <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-bold text-navy-dark">Form Pembuatan Akun Agent</h3>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('admin.agents.store') }}">
                    @csrf
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
                        <input type="text" name="username" value="{{ old('username') }}" required 
                            class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition" 
                            placeholder="Masukkan username agent">
                    </div>
                    
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Email Agent</label>
                        <input type="email" name="email" value="{{ old('email') }}" required 
                            class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition" 
                            placeholder="agent@safeasset.com">
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Nomor HP</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" required 
                            class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition" 
                            placeholder="081234567890">
                    </div>

                    <div class="bg-blue-50 text-blue-800 p-4 rounded-lg text-xs mb-6 border border-blue-200">
                        <i class="fa-solid fa-circle-info mr-1 text-blue-600"></i> Sistem akan membuatkan password sementara secara otomatis. Pastikan Anda mencatatnya setelah menekan tombol Buat.
                    </div>
                    
                    <button type="submit" class="w-full bg-gold hover:bg-[#82583d] text-white font-bold py-3 rounded-lg transition shadow">
                        <i class="fa-solid fa-save mr-1"></i> Buat Akun Agent
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection