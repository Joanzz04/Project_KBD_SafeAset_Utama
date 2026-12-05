{{-- Modal konfirmasi hapus akun Agent (dipakai di Kelola Agent dan Daftar Akun). --}}
@php
    $oldTargetId = (int) old('delete_agent_id', 0);
    $oldListings = (int) old('delete_agent_listings', 0);
    $oldTransactions = (int) old('delete_agent_transactions', 0);
    $oldNeedsReplacement = $oldListings > 0 || $oldTransactions > 0;
@endphp

<div id="delete-agent-modal" class="fixed inset-0 z-50 {{ $oldTargetId > 0 ? 'flex' : 'hidden' }} items-center justify-center bg-black/50 px-4">
    <div class="bg-white rounded-xl shadow-xl border border-gray-200 max-w-md w-full overflow-hidden">
        <div class="bg-navy-dark text-white px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-bold">
                <i class="fa-solid fa-user-xmark text-red-400 mr-2"></i>
                Hapus Akun Agent
            </h3>
            <button type="button" onclick="closeDeleteAgentModal()" class="text-gray-400 hover:text-white" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="delete-agent-form" method="POST" action="{{ old('delete_agent_action', '#') }}" class="p-6 space-y-4">
            @csrf
            @method('DELETE')
            <input type="hidden" name="delete_agent_id" id="delete-agent-id-input" value="{{ old('delete_agent_id') }}">
            <input type="hidden" name="delete_agent_username" id="delete-agent-username-input" value="{{ old('delete_agent_username') }}">
            <input type="hidden" name="delete_agent_action" id="delete-agent-action-input" value="{{ old('delete_agent_action') }}">
            <input type="hidden" name="delete_agent_listings" id="delete-agent-listings-input" value="{{ old('delete_agent_listings', 0) }}">
            <input type="hidden" name="delete_agent_transactions" id="delete-agent-transactions-input" value="{{ old('delete_agent_transactions', 0) }}">

            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-xs text-red-900 leading-relaxed">
                Anda akan menghapus akun Agent <b id="delete-agent-target-username">{{ old('delete_agent_username', '-') }}</b>.
                Jika agent belum memiliki riwayat transaksi atau audit log, akun akan dihapus permanen.
                Jika sudah memiliki riwayat, akun akan dinonaktifkan permanen (<b>SUSPENDED</b> &amp; role <b>REVOKED</b>) dan dikeluarkan dari semua sesi aktif agar jejak audit tetap terjaga.
            </div>

            <div id="delete-agent-workload-box" class="{{ $oldNeedsReplacement ? '' : 'hidden' }} space-y-3">
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-900">
                    <i class="fa-solid fa-triangle-exclamation mr-1 text-amber-600"></i>
                    <span id="delete-agent-workload-text">
                        Agent ini masih menangani {{ $oldListings }} listing aktif/menunggu validasi dan {{ $oldTransactions }} transaksi berjalan.
                    </span>
                </div>

                <div>
                    <label for="delete-agent-replacement" class="block text-xs font-semibold text-gray-700 mb-1">
                        Pilih Agent Pengganti <span class="text-red-600">*</span>
                    </label>
                    <select id="delete-agent-replacement" name="replacement_agent_id"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-400">
                        <option value="">-- Pilih agent pengganti aktif --</option>
                        @foreach($replacementAgents as $candidate)
                            <option value="{{ $candidate->id }}" {{ (string) old('replacement_agent_id') === (string) $candidate->id ? 'selected' : '' }}>
                                {{ $candidate->username }}
                            </option>
                        @endforeach
                    </select>
                    <p id="delete-agent-no-replacement" class="hidden text-xs text-red-600 mt-1">
                        Belum ada agent aktif lain untuk menggantikan tugas. Buat akun agent baru terlebih dahulu.
                    </p>
                    @error('replacement_agent_id')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="delete-agent-reason" class="block text-xs font-semibold text-gray-700 mb-1">
                    Alasan Penghapusan Akun Agent <span class="text-red-600">*</span>
                </label>
                <textarea id="delete-agent-reason" name="delete_reason" rows="3" minlength="10" maxlength="500" required
                          placeholder="Contoh: Agent sudah mengundurkan diri / tidak lagi bekerja di perusahaan."
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400">{{ old('delete_reason') }}</textarea>
                @error('delete_reason')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeDeleteAgentModal()"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                    Batal
                </button>
                <button type="submit" id="delete-agent-submit-btn"
                        class="px-4 py-2 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg transition">
                    Hapus Akun Agent
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function syncDeleteAgentModalState(userId, listings, transactions, resetSelection) {
        const needsReplacement = listings > 0 || transactions > 0;
        const box = document.getElementById('delete-agent-workload-box');
        const text = document.getElementById('delete-agent-workload-text');
        const select = document.getElementById('delete-agent-replacement');
        const noReplacement = document.getElementById('delete-agent-no-replacement');

        if (resetSelection) {
            select.value = '';
        }

        let availableOptions = 0;
        Array.from(select.options).forEach(function (opt) {
            if (!opt.value) {
                return;
            }
            const isTarget = String(opt.value) === String(userId);
            opt.hidden = isTarget;
            opt.disabled = isTarget;
            if (isTarget && opt.selected) {
                select.value = '';
            }
            if (!isTarget) {
                availableOptions++;
            }
        });

        if (needsReplacement) {
            box.classList.remove('hidden');
            text.textContent = 'Agent ini masih menangani ' + listings + ' listing aktif/menunggu validasi dan ' + transactions + ' transaksi berjalan. Tugas akan dialihkan ke agent pengganti.';
            select.required = true;
            noReplacement.classList.toggle('hidden', availableOptions > 0);
        } else {
            box.classList.add('hidden');
            select.required = false;
            select.value = '';
            noReplacement.classList.add('hidden');
        }
    }

    function openDeleteAgentModal(button) {
        const action = button.dataset.action;
        const userId = button.dataset.userId;
        const username = button.dataset.username;
        const listings = parseInt(button.dataset.listings || '0', 10);
        const transactions = parseInt(button.dataset.transactions || '0', 10);

        document.getElementById('delete-agent-form').action = action;
        document.getElementById('delete-agent-id-input').value = userId;
        document.getElementById('delete-agent-username-input').value = username;
        document.getElementById('delete-agent-action-input').value = action;
        document.getElementById('delete-agent-listings-input').value = listings;
        document.getElementById('delete-agent-transactions-input').value = transactions;
        document.getElementById('delete-agent-target-username').textContent = username;

        syncDeleteAgentModalState(userId, listings, transactions, true);

        const modal = document.getElementById('delete-agent-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDeleteAgentModal() {
        const modal = document.getElementById('delete-agent-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    (function () {
        const oldTargetId = {{ $oldTargetId }};
        if (oldTargetId > 0) {
            syncDeleteAgentModalState(oldTargetId, {{ $oldListings }}, {{ $oldTransactions }}, false);
        }
    })();
</script>
