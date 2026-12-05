@extends('layouts.app')

@section('title', 'Verifikasi Dua Langkah')

@section('content')
    <div class="max-w-lg mx-auto mt-10">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h1 class="text-2xl font-bold text-navy-dark mb-1 text-center">Verifikasi Dua Langkah</h1>
            <p class="text-gray-500 text-sm text-center mb-6">
                Akun <span class="font-semibold">{{ $user->username }}</span> memakai kode dari aplikasi authenticator.
            </p>

            @if ($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded text-xs mb-4">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @unless ($enrolled)
                <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-800 p-3 rounded text-xs mb-4">
                    Pendaftaran pertama. Masukkan kunci di bawah ke aplikasi authenticator
                    (Google Authenticator, Aegis, 1Password, dsb), lalu masukkan kode 6 digit yang muncul.
                </div>

                <div class="mb-4">
                    <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">Kunci manual (Base32)</p>
                    <code class="block bg-gray-900 text-green-300 text-sm px-3 py-2 rounded break-all select-all">{{ $secret }}</code>
                </div>

                <div class="mb-4">
                    <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">Tautan otpauth://</p>
                    <code class="block bg-gray-100 text-gray-700 text-[11px] px-3 py-2 rounded break-all select-all">{{ $otpauthUri }}</code>
                </div>

                <div class="mb-5">
                    <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">Kode pemulihan (simpan sekarang)</p>
                    <div class="grid grid-cols-2 gap-1 text-xs font-mono bg-gray-50 border border-gray-200 rounded p-3">
                        @foreach ($recoveryCodes as $code)
                            <span>{{ $code }}</span>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1">Setiap kode hanya bisa dipakai sekali. Halaman ini tidak menampilkannya lagi.</p>
                </div>
            @endunless

            <form method="POST" action="{{ route('two-factor.verify') }}">
                @csrf
                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    {{ $enrolled ? 'Kode 6 digit' : 'Kode dari authenticator (atau kode pemulihan)' }}
                </label>
                <input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus required
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 tracking-[0.3em] text-center font-mono focus:outline-none focus:border-[#b58360]"
                       placeholder="123456">

                <button type="submit" class="w-full mt-4 bg-[#b58360] hover:bg-[#9a6b4c] text-white font-bold py-2.5 rounded-lg transition">
                    Verifikasi
                </button>
            </form>

            <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-3 text-center">
                @csrf
                <button type="submit" class="text-xs text-gray-500 hover:text-gray-700 underline">Batal, kembali ke halaman masuk</button>
            </form>
        </div>
    </div>
@endsection
