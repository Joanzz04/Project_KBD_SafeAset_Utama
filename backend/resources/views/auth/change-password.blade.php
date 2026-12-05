@extends('layouts.app')

@section('title', 'Ganti Password')

@section('content')
    <div class="max-w-md mx-auto mt-10">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h1 class="text-2xl font-bold text-navy-dark mb-2 text-center">Ganti Password</h1>
            <p class="text-gray-500 text-sm text-center mb-6">
                @if (auth()->user()?->must_change_password)
                    Demi keamanan, Anda wajib mengganti password sementara yang diberikan oleh Admin.
                @else
                    Masukkan password saat ini sebelum menetapkan password baru.
                @endif
            </p>

            @if ($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded text-xs mb-4">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.change') }}">
                @csrf

                @unless (auth()->user()?->must_change_password)
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Password Saat Ini</label>
                        <input name="current_password" type="password" required autocomplete="current-password" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-[#b58360]">
                    </div>
                @endunless

                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Password Baru</label>
                    <input name="password" type="password" required autocomplete="new-password" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-[#b58360]">
                    <div class="text-xs text-gray-500 mt-1">Minimal 8 karakter, kombinasi huruf besar, huruf kecil, angka, dan simbol.</div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Konfirmasi Password Baru</label>
                    <input name="password_confirmation" type="password" required autocomplete="new-password" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-[#b58360]">
                </div>

                <button type="submit" class="w-full bg-[#b58360] hover:bg-[#9a6b4c] text-white font-bold py-2.5 rounded-lg transition">Simpan Password</button>
            </form>
        </div>
    </div>
@endsection
