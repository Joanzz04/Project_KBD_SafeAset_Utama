<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Tambah Properti</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-navy-dark { background-color: #0f172a; }
        .bg-gold { background-color: #9a6b4c; }
        .bg-gold:hover { background-color: #82583d; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

<nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
    <a href="{{ route('home') }}" class="flex items-center space-x-3">
        <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-10 w-auto">
        <span class="font-bold text-xl">Safe<span class="font-light text-gray-300">Asset</span></span>
    </a>
    <div class="flex items-center space-x-6 text-sm">
        <a href="{{ route('home') }}" class="text-gray-300 hover:text-white transition">Beranda</a>
        <a href="{{ route('properties.index') }}" class="text-gray-300 hover:text-white transition">Listing Saya</a>
        <a href="{{ route('profile') }}" class="text-gray-300 hover:text-white transition">Profil</a>
        @include('partials.notification-bell')
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
        </form>
    </div>
</nav>

<main class="max-w-3xl mx-auto px-6 py-10">

    <div class="mb-6">
        <a href="{{ route('properties.index') }}" class="text-sm text-gray-500 hover:text-[#9a6b4c]">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Listing Saya
        </a>
        <h1 class="text-2xl font-bold text-navy-dark mt-2">Tambah Properti</h1>
        <p class="text-gray-500 text-sm mt-1">
            Listing akan berstatus <b>Menunggu Verifikasi</b> sampai admin memeriksa sertifikat.
        </p>
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-5 text-sm">
            <p class="font-semibold mb-1">Periksa kembali data Anda:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('properties.store') }}" method="POST" enctype="multipart/form-data"
          class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
        @csrf

        <div>
            <label for="title" class="block text-sm font-semibold text-gray-700 mb-1">Judul Properti <span class="text-red-500">*</span></label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" maxlength="255" required
                   class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]"
                   placeholder="Contoh: Rumah 2 Lantai Dekat Alun-Alun Cilacap">
        </div>

        <div>
            <label for="agent_id" class="block text-sm font-semibold text-gray-700 mb-1">Pilih Agent <span class="text-red-500">*</span></label>
            @if($agents->isEmpty())
                <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2.5">
                    Belum ada agent aktif. Silakan hubungi admin untuk menambahkan agent.
                </p>
            @else
                <select id="agent_id" name="agent_id" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#b58360]">
                    <option value="" disabled {{ old('agent_id') ? '' : 'selected' }}>-- Pilih agent penanggung jawab --</option>
                    @foreach($agents as $agent)
                        <option value="{{ $agent->id }}" {{ (string) old('agent_id') === (string) $agent->id ? 'selected' : '' }}>{{ $agent->username }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1">Agent yang Anda pilih akan memverifikasi listing ini dan mendampingi transaksinya.</p>
            @endif
            @error('agent_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="price" class="block text-sm font-semibold text-gray-700 mb-1">Harga (Rp) <span class="text-red-500">*</span></label>
                <input type="number" id="price" name="price" value="{{ old('price') }}" min="1" step="0.01" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]"
                       placeholder="750000000">
            </div>
            <div>
                <label for="certificate_number" class="block text-sm font-semibold text-gray-700 mb-1">Nomor Sertifikat <span class="text-red-500">*</span></label>
                <input type="text" id="certificate_number" name="certificate_number" value="{{ old('certificate_number') }}" maxlength="100" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]"
                       placeholder="Contoh: SHM 1234/2020">
                <p class="text-xs text-gray-400 mt-1">Nomor tidak disimpan mentah; hanya sidik jari HMAC untuk cek duplikat.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="city" class="block text-sm font-semibold text-gray-700 mb-1">Kota / Kabupaten <span class="text-red-500">*</span></label>
                <input type="text" id="city" name="city" value="{{ old('city') }}" maxlength="100" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]"
                       placeholder="Cilacap">
            </div>
            <div>
                <label for="district" class="block text-sm font-semibold text-gray-700 mb-1">Kecamatan <span class="text-red-500">*</span></label>
                <input type="text" id="district" name="district" value="{{ old('district') }}" maxlength="100" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]"
                       placeholder="Cilacap Tengah">
            </div>
        </div>

        <div>
            <label for="full_address" class="block text-sm font-semibold text-gray-700 mb-1">Alamat Lengkap <span class="text-red-500">*</span></label>
            <textarea id="full_address" name="full_address" rows="3" maxlength="1000" required
                      class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]"
                      placeholder="Jalan, nomor, RT/RW, kelurahan, kode pos">{{ old('full_address') }}</textarea>
            <p class="text-xs text-gray-400 mt-1">Alamat lengkap dienkripsi di database. Publik hanya melihat kota dan kecamatan.</p>
        </div>

        <div>
            <label for="description" class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi</label>
            <textarea id="description" name="description" rows="4" maxlength="5000"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]"
                      placeholder="Kondisi bangunan, luas tanah, fasilitas, dll.">{{ old('description') }}</textarea>
        </div>

        <div>
            <label for="certificate_file" class="block text-sm font-semibold text-gray-700 mb-1">File Sertifikat <span class="text-red-500">*</span></label>
            <input type="file" id="certificate_file" name="certificate_file" accept=".pdf,.jpg,.jpeg,.png" required
                   class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-[#b58360]">
            <p class="text-xs text-gray-400 mt-1">PDF/JPG/JPEG/PNG, maksimal 5 MB. File disimpan di storage privat, bukan folder publik.</p>
        </div>

        <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-800">
            <i class="fa-solid fa-shield-halved mr-1"></i>
            Dengan mengirim, Anda menyatakan data dan sertifikat ini benar. Listing palsu dapat ditolak dan dicatat di audit log.
        </div>

        <div>
            <label for="property_photos" class="block text-sm font-semibold text-gray-700 mb-1">Foto Properti <span class="text-red-500">*</span></label>
            <input type="file" id="property_photos" name="property_photos[]" multiple
                   accept=".jpg,.jpeg,.png"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-[#b58360]"
                   style="max-width: 300px;" multiple>
            <p class="text-xs text-gray-400 mt-1">JPG/PNG, maksimal 5 MB per foto. Maksimal 5 foto.</p>
        </div>
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('properties.index') }}" class="text-sm text-gray-600 hover:text-gray-800 px-4 py-2.5">Batal</a>
            <button type="submit" class="bg-gold text-white text-sm font-semibold px-5 py-2.5 rounded transition">
                <i class="fa-solid fa-paper-plane mr-1"></i> Ajukan Listing
            </button>
        </div>
    </form>
</main>

</body>
</html>
