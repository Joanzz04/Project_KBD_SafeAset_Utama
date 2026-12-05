@extends('layouts.app')

@section('title', 'Ajual Properti - SafeAsset')

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Ajukan Properti Baru</h1>
            <p class="text-gray-600">Isi data listing dan unggah berkas sertifikat serta foto properti.</p>
        </div>

        <form action="{{ route('properties.store') }}" method="POST" enctype="multipart/form-data" class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Judul Properti <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">
                    @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Harga (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" name="price" value="{{ old('price') }}" required min="1" step="0.01"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">
                    @error('price') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kota <span class="text-red-500">*</span></label>
                    <input type="text" name="city" value="{{ old('city') }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">
                    @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kecamatan <span class="text-red-500">*</span></label>
                    <input type="text" name="district" value="{{ old('district') }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">
                    @error('district') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Alamat Lengkap <span class="text-red-500">*</span></label>
                <textarea name="full_address" rows="3" required
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">{{ old('full_address') }}</textarea>
                @error('full_address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <p class="text-xs text-gray-500 mt-1">Alamat disimpan dalam bentuk terenkripsi.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                <textarea name="description" rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">{{ old('description') }}</textarea>
                @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Sertifikat <span class="text-red-500">*</span></label>
                    <input type="text" name="certificate_number" value="{{ old('certificate_number') }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">
                    @error('certificate_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    <p class="text-xs text-gray-500 mt-1">Disimpan sebagai blind index (hash), bukan teks asli.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Berkas Sertifikat <span class="text-red-500">*</span></label>
                    <input type="file" name="certificate_file" required accept=".pdf,.jpg,.jpeg,.png"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">
                    @error('certificate_file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    <p class="text-xs text-gray-500 mt-1">PDF, JPG, atau PNG. Maksimal 5 MB.</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Foto Properti <span class="text-red-500">*</span></label>
                <input type="file" name="property_photos[]" multiple required accept=".jpg,.jpeg,.png"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#b58360] focus:border-[#b58360] outline-none">
                @error('property_photos') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <p class="text-xs text-gray-500 mt-1">Pilih 1 hingga 5 foto. Format JPG atau PNG saja. Maksimal 5 MB per foto.</p>
            </div>

            <div class="pt-4">
                <button type="submit"
                        class="bg-[#9a6b4c] hover:bg-[#82583d] text-white px-6 py-2.5 rounded-md font-semibold transition">
                    Ajukan Properti
                </button>
                <a href="{{ route('properties.index') }}"
                   class="ml-3 text-sm text-gray-600 hover:text-gray-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
