<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeAsset - Daftar Jadi Penjual</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo_web.png') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        .bg-navy { background-color: #1e293b; }
        .bg-navy-dark { background-color: #0f172a; }
        .bg-gold { background-color: #9a6b4c; }
        .bg-gold:hover { background-color: #82583d; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans min-h-screen flex flex-col justify-between">

    <!-- NAVBAR -->
    <nav class="bg-navy-dark text-white px-8 py-4 flex items-center justify-between border-b border-gray-700">
        <a href="{{ route('home') }}" class="flex items-center space-x-3">
            <img src="{{ asset('assets/images/logo_web.png') }}" alt="SafeAsset Logo" class="h-12 w-auto object-contain">
            <div>
                <span class="text-xl font-bold tracking-wider text-white">Safe<span class="font-light text-gray-300">Asset</span></span>
                <p class="text-[10px] text-gray-400 -mt-1">Your Trusted Property Partner</p>
            </div>
        </a>
        <div class="flex items-center space-x-4">
            <a href="{{ route('profile') }}" class="text-sm text-gray-300 hover:text-white transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Profil
            </a>
            @include('partials.notification-bell')
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded transition">Logout</button>
            </form>
        </div>
    </nav>

    @if(session('success'))
        <div class="bg-green-600 text-white text-center py-2.5 text-sm font-medium">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-600 text-white text-center py-2.5 text-sm font-medium">{{ session('error') }}</div>
    @endif

    <main class="max-w-2xl w-full mx-auto px-6 py-10">
        <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
            <div class="bg-navy text-white p-6">
                <h1 class="text-xl font-bold">Daftar Jadi Penjual</h1>
                <p class="text-sm text-gray-300 mt-1">Verifikasi identitas diperlukan sebelum Anda dapat menjual properti.</p>
            </div>

            <div class="p-6">
                @if($isSeller)
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <div class="flex items-center space-x-2 text-green-700 font-bold text-sm mb-1">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Akun Penjual Aktif</span>
                        </div>
                        <p class="text-xs text-gray-600">Anda sudah terverifikasi sebagai Penjual.</p>
                    </div>

                @elseif($application?->status === 'PENDING')
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                        <div class="flex items-center space-x-2 text-amber-800 font-bold text-sm mb-1">
                            <i class="fa-solid fa-hourglass-half"></i>
                            <span>Pengajuan sedang diperiksa</span>
                        </div>
                        <p class="text-xs text-gray-600">
                            Dikirim {{ $application->created_at->format('d M Y H:i') }}. Proses biasanya 1-2 hari kerja.
                            Anda akan melihat hasilnya di halaman ini dan di profil.
                        </p>
                    </div>

                @else
                    @if($application?->status === 'REJECTED')
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                            <div class="flex items-center space-x-2 text-red-700 font-bold text-sm mb-1">
                                <i class="fa-solid fa-circle-xmark"></i>
                                <span>Pengajuan sebelumnya ditolak</span>
                            </div>
                            <p class="text-xs text-gray-700">Alasan: {{ $application->rejection_reason }}</p>
                            <p class="text-xs text-gray-500 mt-1">Perbaiki data di bawah, lalu kirim ulang.</p>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg p-3 mb-6">
                            Periksa kembali isian Anda. Ada {{ $errors->count() }} kesalahan.
                        </div>
                    @endif

                    <form action="{{ route('seller.apply.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                        @csrf

                        <fieldset class="space-y-4">
                            <legend class="text-lg font-bold text-gray-800 border-b pb-2 w-full">Identitas</legend>

                            <div>
                                <label for="nik" class="block text-sm font-medium mb-1">NIK (16 digit)</label>
                                <input id="nik" name="nik" type="text" inputmode="numeric" maxlength="16" autocomplete="off" required
                                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]">
                                @error('nik') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="ktp_photo" class="block text-sm font-medium mb-1">Foto KTP</label>
                                <input id="ktp_photo" name="ktp_photo" type="file" accept="image/png,image/jpeg" required
                                       class="w-full text-sm">
                                <p class="text-xs text-gray-500 mt-1">Seluruh sisi KTP harus terlihat dan tulisan terbaca. JPG atau PNG, maksimal 4 MB.</p>
                                @error('ktp_photo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </fieldset>

                        <fieldset class="space-y-4">
                            <legend class="text-lg font-bold text-gray-800 border-b pb-2 w-full">Rekening pencairan dana</legend>

                            <div class="bg-amber-50 border border-amber-200 rounded p-3 text-xs text-amber-900">
                                <i class="fa-solid fa-circle-info mr-1"></i>
                                Rekening harus <b>atas nama yang sama dengan nama di KTP</b>. Pengajuan dengan nama berbeda akan ditolak.
                            </div>

                            <div class="relative">
                                <label for="bank_search" class="block text-sm font-medium mb-1">Nama bank</label>
                                
                                <!-- Input Pencarian -->
                                <input type="text" id="bank_search" autocomplete="off" placeholder="-- Ketik atau Pilih Bank --"
                                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360] bg-white cursor-text">
                                
                                <!-- Pesan Error Validasi Frontend -->
                                <p id="bank_error_msg" class="text-xs text-red-600 mt-1 hidden">Nama bank tidak ada di dalam daftar.</p>

                                <!-- Input Hidden untuk dikirim ke Laravel -->
                                <input type="hidden" name="bank_name" id="bank_name_value" value="{{ old('bank_name') }}">

                                <!-- Dropdown Custom -->
                                <div id="bank_dropdown" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded shadow-lg max-h-60 overflow-y-auto">
                                    <!-- List Bank akan di-generate via JS -->
                                </div>
                                @error('bank_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="bank_account_number" class="block text-sm font-medium mb-1">Nomor rekening</label>
                                <input id="bank_account_number" name="bank_account_number" type="text" inputmode="numeric" autocomplete="off" required
                                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]">
                                @error('bank_account_number') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="bank_account_holder" class="block text-sm font-medium mb-1">Nama pemilik rekening</label>
                                <input id="bank_account_holder" name="bank_account_holder" type="text" value="{{ old('bank_account_holder') }}" required
                                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#b58360]">
                                <p class="text-xs text-gray-500 mt-1">Tulis persis seperti yang tertera di buku tabungan atau aplikasi bank.</p>
                                @error('bank_account_holder') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </fieldset>

                        <fieldset class="space-y-3">
                            <legend class="text-lg font-bold text-gray-800 border-b pb-2 w-full">Syarat &amp; Ketentuan</legend>

                            <div class="border border-gray-200 rounded-lg bg-gray-50 p-4 max-h-56 overflow-y-auto" tabindex="0"
                                 aria-label="Syarat dan Ketentuan Penjual">
                                @include('partials.seller-terms')
                            </div>
                            <p class="text-xs">
                                <a href="{{ route('seller.terms') }}" target="_blank" rel="noopener"
                                   class="text-[#9a6b4c] font-semibold hover:underline">
                                    Buka di halaman penuh <i class="fa-solid fa-arrow-up-right-from-square text-[10px] ml-0.5"></i>
                                </a>
                            </p>

                            <label class="flex items-start space-x-2 text-sm">
                                <input type="checkbox" id="terms_accepted" name="terms_accepted" value="1" class="mt-1" required>
                                <span>Saya telah membaca, memahami, dan menyetujui Syarat &amp; Ketentuan Penjual
                                    (versi {{ \App\Support\SellerTerms::VERSION }}).</span>
                            </label>
                            @error('terms_accepted') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </fieldset>

                        <button type="submit" id="seller-submit" class="w-full bg-gold text-white font-semibold py-2.5 px-4 rounded text-sm transition shadow">
                            Kirim Pengajuan
                        </button>
                    </form>

                    <script>
                        // Tombol kirim aktif hanya setelah S&K dicentang. Server tetap memvalidasi.
                        (function () {
                            var box = document.getElementById('terms_accepted');
                            var btn = document.getElementById('seller-submit');
                            if (!box || !btn) return;
                            function sync() {
                                btn.disabled = !box.checked;
                                btn.classList.toggle('opacity-50', !box.checked);
                                btn.classList.toggle('cursor-not-allowed', !box.checked);
                            }
                            box.addEventListener('change', sync);
                            sync();
                        })();
                    </script>
                @endif
            </div>
        </div>
    </main>

    <footer class="bg-navy-dark text-gray-400 text-center py-4 text-xs">
        &copy; 2026 SafeAsset Protocol. All rights reserved.
    </footer>

    <!-- SCRIPT CUSTOM DROPDOWN & VALIDASI -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Daftar Bank
            const bankList = [
                "BRI (Bank Rakyat Indonesia)",
                "Bank Mandiri",
                "BNI (Bank Negara Indonesia)",
                "BTN (Bank Tabungan Negara)",
                "BCA (Bank Central Asia)",
                "Bank CIMB Niaga",
                "Bank Danamon",
                "Bank Permata",
                "Bank Mega",
                "Allo Bank"
            ];

            // Elemen DOM
            const searchInput = document.getElementById('bank_search');
            if (!searchInput) { return; } // halaman tanpa form (mis. pengajuan sedang diproses)
            const hiddenInput = document.getElementById('bank_name_value');
            const dropdown = document.getElementById('bank_dropdown');
            const errorMsg = document.getElementById('bank_error_msg');
            // Form pengajuan itu sendiri. JANGAN pakai document.querySelector('form'): itu mengambil
            // form pertama di halaman, yaitu form Logout di navbar.
            const form = searchInput.closest('form');

            // Set nilai awal jika ada old value
            if(hiddenInput.value) {
                searchInput.value = hiddenInput.value;
            }

            // Fungsi Render Dropdown
            function renderDropdown(filterText = '') {
                dropdown.innerHTML = '';
                const filtered = bankList.filter(bank => bank.toLowerCase().includes(filterText.toLowerCase()));

                if (filtered.length === 0) {
                    dropdown.classList.add('hidden');
                    return;
                }

                filtered.forEach(bank => {
                    const div = document.createElement('div');
                    div.className = 'px-4 py-2 cursor-pointer text-sm text-gray-700 hover:bg-gray-100';
                    div.textContent = bank;
                    
                    // SAAT DIKLIK DARI DAFTAR, BARU SIMPAN KE HIDDEN INPUT
                    div.addEventListener('click', function() {
                        searchInput.value = bank;
                        hiddenInput.value = bank; 
                        dropdown.classList.add('hidden');
                        errorMsg.classList.add('hidden'); 
                        searchInput.classList.remove('border-red-500'); 
                    });

                    dropdown.appendChild(div);
                });

                dropdown.classList.remove('hidden');
            }

            // SAAT MENGETIK MANUAL: KOSONGKAN HIDDEN INPUT
            searchInput.addEventListener('input', function() {
                hiddenInput.value = ''; // <--- PERUBAHAN PENTING DI SINI
                errorMsg.classList.add('hidden'); 
                searchInput.classList.remove('border-red-500');
                renderDropdown(this.value);
            });

            searchInput.addEventListener('focus', function() {
                renderDropdown(this.value);
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !dropdown.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });

            // VALIDASI SAAT FORM DISUBMIT
            form.addEventListener('submit', function(e) {
                if (!bankList.includes(searchInput.value)) {
                    e.preventDefault(); 
                    errorMsg.classList.remove('hidden');
                    searchInput.classList.add('border-red-500');
                    searchInput.focus();
                }
            });
        });
    </script>
</body>
</html>