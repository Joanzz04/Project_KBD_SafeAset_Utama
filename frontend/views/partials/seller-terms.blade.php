{{--
    Isi Syarat & Ketentuan Penjual. Dipakai di form pengajuan seller dan halaman penuh.
    Jika isi diubah, naikkan App\Support\SellerTerms::VERSION dan UPDATED_AT.
--}}
<div class="space-y-5 text-sm leading-relaxed text-gray-700">
    <p class="text-xs text-gray-500">
        Versi {{ \App\Support\SellerTerms::VERSION }} &middot; Diperbarui {{ \App\Support\SellerTerms::UPDATED_AT }}
    </p>

    <p>
        Syarat dan Ketentuan ini mengatur hak dan kewajiban Anda sebagai Penjual di SafeAsset, platform perantara
        jual beli properti. Dengan mengajukan diri sebagai Penjual, Anda menyatakan telah membaca dan menyetujuinya.
    </p>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">1. Pengertian</h3>
        <ul class="list-disc ml-5 space-y-1">
            <li><b>SafeAsset</b>: platform yang mempertemukan Penjual dan Pembeli serta menyediakan verifikasi, penawaran, dan mekanisme transaksi.</li>
            <li><b>Penjual</b>: pengguna yang pengajuannya disetujui untuk memasang properti.</li>
            <li><b>Pembeli</b>: pengguna yang mengajukan penawaran atau membeli properti.</li>
            <li><b>Agent</b>: pihak yang dipilih Penjual untuk memverifikasi listing dan mendampingi transaksi.</li>
            <li><b>Escrow</b>: mekanisme penahanan dana transaksi oleh platform sampai ketentuan penyelesaian transaksi terpenuhi.</li>
        </ul>
    </section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">2. Syarat Menjadi Penjual</h3>
        <ul class="list-disc ml-5 space-y-1">
            <li>Berusia minimal 18 tahun atau cakap hukum, dan memiliki KTP Indonesia yang masih berlaku.</li>
            <li>Satu NIK hanya dapat dipakai untuk satu akun.</li>
            <li>Seluruh data yang Anda berikan benar, lengkap, dan milik Anda sendiri.</li>
            <li>Persetujuan tidak otomatis. SafeAsset berhak menyetujui atau menolak pengajuan berdasarkan hasil verifikasi.</li>
        </ul>
    </section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">3. Verifikasi Identitas dan Rekening</h3>
        <ul class="list-disc ml-5 space-y-1">
            <li>Anda wajib memberikan NIK, foto KTP, dan rekening bank untuk pencairan dana.</li>
            <li>Nama pemilik rekening harus sama dengan nama pada KTP. Pengajuan dengan nama berbeda dapat ditolak.</li>
            <li>SafeAsset dapat meminta data atau dokumen tambahan sewaktu-waktu.</li>
            <li>Memberikan data atau dokumen palsu dapat berakibat penolakan, pembekuan akun, dan pelaporan kepada pihak berwenang.</li>
        </ul>
    </section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">4. Pelindungan Data Pribadi</h3>
        <ul class="list-disc ml-5 space-y-1">
            <li>Data Anda digunakan untuk verifikasi identitas, keamanan akun, pemrosesan transaksi, dan pemenuhan kewajiban hukum.</li>
            <li>Data identitas dan rekening disimpan dalam bentuk terenkripsi dan hanya dapat diakses pihak yang berwenang di SafeAsset.</li>
            <li>Data Anda tidak dijual kepada pihak ketiga.</li>
            <li>Pemrosesan data mengacu pada Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi. Permintaan akses, perbaikan, atau penghapusan data dapat diajukan melalui admin SafeAsset sesuai ketentuan hukum yang berlaku.</li>
        </ul>
    </section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">5. Kewajiban atas Listing Properti</h3>
        <ul class="list-disc ml-5 space-y-1">
            <li>Anda adalah pemilik sah properti, atau pihak yang berwenang menjualnya dengan dasar hukum yang jelas.</li>
            <li>Nomor dan dokumen sertifikat yang diunggah asli, berlaku, dan sesuai dengan properti.</li>
            <li>Informasi listing (harga, lokasi, luas, kondisi, dan foto) benar dan tidak menyesatkan.</li>
            <li>Anda mengungkapkan sengketa, sitaan, jaminan, atau beban lain yang melekat pada properti.</li>
            <li>Satu properti hanya dipasang dalam satu listing aktif. Dilarang memasang properti milik orang lain.</li>
        </ul>
    </section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">6. Verifikasi Listing</h3>
        <ul class="list-disc ml-5 space-y-1">
            <li>Anda memilih Agent untuk memverifikasi listing. Listing tampil kepada publik setelah disetujui.</li>
            <li>SafeAsset dan Agent dapat menolak, meminta perbaikan, atau menonaktifkan listing yang tidak memenuhi syarat.</li>
            <li>Persetujuan listing adalah hasil pemeriksaan administratif platform dan bukan jaminan atas keabsahan hukum properti. Tanggung jawab atas kebenaran data dan dokumen tetap pada Penjual.</li>
        </ul>
    </section>

    <section>
    <h3 class="font-bold text-gray-900 mb-1">7. Penawaran dan Transaksi</h3>
    <ul class="list-disc ml-5 space-y-1">
        <li>Pembeli dapat mengajukan penawaran. Anda berhak menerima, menolak, atau mengajukan tawaran balik.</li>
        <li>Menerima penawaran memulai transaksi dan mengubah status listing menjadi Dipesan. Penawaran lain yang masih menunggu ditutup otomatis.</li>
        <li>Penawaran memiliki batas waktu tanggapan. Penawaran yang tidak ditanggapi dapat kedaluwarsa.</li>
        <li>Menerima penawaran menyatakan kesediaan Anda melanjutkan transaksi pada harga yang disepakati.</li>
        <li>Dana transaksi diproses melalui mekanisme escrow dan dicairkan ke rekening terverifikasi atas nama Anda setelah ketentuan penyelesaian transaksi terpenuhi.</li>
        {{-- ✅ TAMBAHAN --}}
        <li>Setiap transaksi yang berhasil diselesaikan melalui SafeAsset menimbulkan kewajiban pembayaran komisi kepada SafeAsset sebagaimana diatur pada Bagian 8 (Biaya).</li>
    </ul>
</section>

    <section>
    <h3 class="font-bold text-gray-900 mb-1">8. Biaya dan Komisi</h3>
    <ul class="list-disc ml-5 space-y-1">
        <li>Pendaftaran akun Penjual tidak dikenakan biaya.</li>
        <li>
            Untuk setiap transaksi properti yang berhasil diselesaikan melalui SafeAsset — baik melalui fitur
            pembayaran/escrow SafeAsset maupun transaksi yang dinegosiasikan dan/atau dilaporkan melalui SafeAsset —
            Penjual bersedia dan wajib membayarkan <b>komisi kepada SafeAsset sebesar 5% (lima persen)</b> dari nilai
            transaksi (harga jual yang disepakati).
        </li>
        <li>Komisi dihitung berdasarkan nilai transaksi sebelum pajak, kecuali ditentukan lain secara tertulis oleh SafeAsset.</li>
        <li>Komisi wajib dibayarkan paling lambat 7 (tujuh) hari kalender setelah transaksi dinyatakan selesai atau setelah ditagihkan oleh SafeAsset, mana yang lebih dahulu.</li>
        <li>Apabila transaksi diproses melalui fitur pembayaran/escrow SafeAsset, SafeAsset berhak memotong komisi secara langsung dari dana transaksi sebelum pencairan kepada Penjual.</li>
        <li>Keterlambatan pembayaran komisi dapat dikenai sanksi berupa penangguhan Akun Penjual, pembatasan fitur, dan/atau tindakan lain sebagaimana diatur pada Bagian 10 (Sanksi).</li>
        <li>SafeAsset berhak mengubah besaran komisi sewaktu-waktu dengan pemberitahuan minimal 14 (empat belas) hari sebelumnya melalui email, notifikasi platform, atau kanal resmi lainnya. Perubahan berlaku untuk transaksi yang terjadi setelah tanggal berlaku perubahan.</li>
        <li>Komisi yang telah dibayarkan tidak dapat dikembalikan, kecuali transaksi dibatalkan secara sah karena kesalahan SafeAsset atau keadaan memaksa (force majeure).</li>
        <li>Besaran komisi belum termasuk pajak (misalnya PPN) yang mungkin berlaku sesuai peraturan perpajakan Indonesia.</li>
    </ul>
</section>

    <section>
    <h3 class="font-bold text-gray-900 mb-1">9. Larangan</h3>
    <ul class="list-disc ml-5 space-y-1">
        <li>Memberikan data atau dokumen palsu, atau memalsukan identitas.</li>
        <li>Memanipulasi harga atau penawaran, misalnya menawar listing sendiri melalui akun lain.</li>
        {{-- ✅ DIPERKUAT --}}
        <li>Mengalihkan transaksi ke luar platform — termasuk transaksi yang telah dinegosiasikan atau dilaporkan melalui SafeAsset — untuk menghindari verifikasi, escrow, atau kewajiban komisi.</li>
        <li>Membagikan akun atau kata sandi kepada orang lain.</li>
        <li>Mengakses data pengguna lain tanpa hak, atau mengganggu keamanan sistem.</li>
        <li>Memasang konten yang melanggar hukum.</li>
    </ul>
</section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">10. Sanksi</h3>
        <ul class="list-disc ml-5 space-y-1">
            <li>Pelanggaran dapat dikenai peringatan, penonaktifan listing, pembekuan akun, atau pencabutan peran Penjual (listing aktif ikut dinonaktifkan).</li>
            <li>Dana dalam transaksi yang bersengketa dapat ditahan sampai sengketa diselesaikan.</li>
            <li>SafeAsset dapat melaporkan dugaan pelanggaran hukum kepada pihak yang berwenang.</li>
        </ul>
    </section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">11. Penyelesaian Sengketa</h3>
        <p>Sengketa diselesaikan terlebih dahulu secara musyawarah melalui SafeAsset. Bila tidak tercapai kesepakatan, sengketa diselesaikan menurut hukum yang berlaku di Republik Indonesia.</p>
    </section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">12. Batasan Tanggung Jawab</h3>
        <p>SafeAsset adalah platform perantara. SafeAsset tidak menjamin kebenaran informasi yang dibuat pengguna, tidak menjamin suatu transaksi akan terjadi, dan tidak bertanggung jawab atas kerugian akibat data atau dokumen yang tidak benar dari pengguna, sejauh diizinkan oleh hukum.</p>
    </section>

    <section>
        <h3 class="font-bold text-gray-900 mb-1">13. Perubahan Syarat dan Ketentuan</h3>
        <p>Syarat dan Ketentuan ini dapat diperbarui sewaktu-waktu. Versi dan tanggal pembaruan tercantum di bagian atas. Perubahan penting akan diinformasikan, dan penggunaan layanan setelah pemberitahuan dianggap sebagai persetujuan atas versi terbaru.</p>
    </section>

    <section>
    <h3 class="font-bold text-gray-900 mb-1">14. Persetujuan</h3>
    <p>
        Dengan mencentang kotak persetujuan pada formulir pengajuan, Anda menyatakan telah membaca, memahami, dan
        menyetujui Syarat dan Ketentuan ini, <b>termasuk kewajiban pembayaran komisi sebesar 5% (lima persen) atas
        setiap transaksi yang berhasil diselesaikan melalui SafeAsset sebagaimana diatur pada Bagian 8</b>.
        Persetujuan Anda dicatat (versi, waktu, dan alamat IP) sebagai bukti.
    </p>
</section>
</div>
