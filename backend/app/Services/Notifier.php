<?php

namespace App\Services;

use App\Models\Offer;
use App\Models\Property;
use App\Models\SellerApplication;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pengirim notifikasi terpusat (pola sama dengan AuditLogger).
 *
 * Aturan:
 * - Isi notifikasi tidak boleh memuat PII mentah (email, telepon, NIK, rekening).
 * - Kegagalan mengirim notifikasi tidak boleh menggagalkan aksi utama.
 * - Tautan disimpan sebagai path relatif supaya tidak bergantung pada domain.
 */
class Notifier
{
    // ---------------------------------------------------------------
    // Pengajuan Seller
    // ---------------------------------------------------------------

    /** Ke semua ADMIN: ada pengajuan seller baru. */
    public function sellerApplicationSubmitted(SellerApplication $application): void
    {
        $username = $application->user?->username ?? 'Pengguna';

        $this->send(
            $this->usersWithRole(['ADMIN']),
            new InAppNotification(
                'SELLER_APPLICATION_SUBMITTED',
                'Pengajuan Seller Baru',
                "{$username} mengajukan diri menjadi Penjual dan menunggu verifikasi.",
                route('admin.seller-applications.show', $application, false),
                'info'
            )
        );
    }

    /** Ke pemohon: pengajuan disetujui. */
    public function sellerApproved(?User $user): void
    {
        if (! $user) {
            return;
        }

        $this->send($user, new InAppNotification(
            'SELLER_APPROVED',
            'Pengajuan Seller Disetujui',
            'Selamat! Akun Anda kini berstatus Penjual. Anda bisa mulai mengunggah listing properti.',
            route('properties.create', [], false),
            'success'
        ));
    }

    /** Ke pemohon: pengajuan ditolak beserta alasannya. */
    public function sellerRejected(?User $user, string $reason): void
    {
        if (! $user) {
            return;
        }

        $this->send($user, new InAppNotification(
            'SELLER_REJECTED',
            'Pengajuan Seller Ditolak',
            'Alasan: '.Str::limit($reason, 300).' Perbaiki data Anda lalu ajukan ulang.',
            route('seller.apply', [], false),
            'danger'
        ));
    }

    /** Ke seller: role Penjual dicabut admin. */
    public function sellerRevoked(?User $user, string $reason, int $removedListings = 0): void
    {
        if (! $user) {
            return;
        }

        $message = 'Role Penjual Anda dicabut oleh admin. Alasan: '.Str::limit($reason, 300);
        if ($removedListings > 0) {
            $message .= " {$removedListings} listing Anda dinonaktifkan.";
        }

        $this->send($user, new InAppNotification(
            'SELLER_REVOKED',
            'Role Penjual Dicabut',
            $message,
            route('profile', [], false),
            'warning'
        ));
    }

    // ---------------------------------------------------------------
    // Listing properti
    // ---------------------------------------------------------------

    /**
     * Listing baru diajukan.
     * - ADMIN: ada listing yang menunggu verifikasi.
     * - AGENT yang dipilih seller: diberi tahu bahwa ia dipilih. Jika listing belum punya agent
     *   (data lama), semua agent aktif diberi tahu seperti sebelumnya.
     */
    public function listingSubmitted(Property $property): void
    {
        $seller = User::find($property->seller_id);
        $sellerName = $seller?->username ?? 'penjual';
        $title = Str::limit($property->title, 60);

        $this->send(
            $this->usersWithRole(['ADMIN']),
            new InAppNotification(
                'LISTING_SUBMITTED',
                'Listing Baru Menunggu Verifikasi',
                "\"{$title}\" dari {$sellerName} menunggu verifikasi.",
                route('admin.properties', [], false),
                'info'
            )
        );

        $chosen = $property->agent_id ? User::find($property->agent_id) : null;

        if ($chosen) {
            $this->send($chosen, new InAppNotification(
                'AGENT_CHOSEN',
                'Anda Dipilih Menjadi Agent',
                "{$sellerName} memilih Anda sebagai agent untuk \"{$title}\". Silakan verifikasi listing ini.",
                route('agent.listings', [], false),
                'info'
            ));

            return;
        }

        $this->send(
            $this->usersWithRole(['AGENT']),
            new InAppNotification(
                'LISTING_SUBMITTED',
                'Listing Baru Menunggu Verifikasi',
                "\"{$title}\" dari {$sellerName} menunggu verifikasi.",
                route('agent.listings', [], false),
                'info'
            )
        );
    }

    /** Ke seller: listing disetujui (oleh agent pilihannya atau oleh admin). */
    public function listingApproved(Property $property, ?User $agent = null): void
    {
        $seller = User::find($property->seller_id);
        if (! $seller) {
            return;
        }

        $title = Str::limit($property->title, 60);

        if ($agent) {
            $this->send($seller, new InAppNotification(
                'LISTING_APPROVED',
                'Listing Disetujui Agent',
                "\"{$title}\" telah diverifikasi dan disetujui oleh agent {$agent->username}. Listing Anda kini tayang.",
                route('properties.show', ['property' => $property->id], false),
                'success'
            ));

            return;
        }

        $this->send($seller, new InAppNotification(
            'LISTING_APPROVED',
            'Listing Disetujui',
            "\"{$title}\" telah disetujui dan kini tayang.",
            route('properties.show', ['property' => $property->id], false),
            'success'
        ));
    }

    /** Ke seller: listing ditolak. */
    public function listingRejected(Property $property, ?string $reason = null): void
    {
        $seller = User::find($property->seller_id);
        if (! $seller) {
            return;
        }

        $message = '"'.Str::limit($property->title, 60).'" ditolak.';
        if ($reason) {
            $message .= ' Alasan: '.Str::limit($reason, 300);
        }

        $this->send($seller, new InAppNotification(
            'LISTING_REJECTED',
            'Listing Ditolak',
            $message,
            route('properties.index', [], false),
            'danger'
        ));
    }

    // ---------------------------------------------------------------
    // Penawaran dan transaksi
    // ---------------------------------------------------------------

    /** Ke seller: properti ditawar buyer. */
    public function offerReceived(Offer $offer, Property $property, User $buyer): void
    {
        $seller = User::find($property->seller_id);
        if (! $seller) {
            return;
        }

        $this->send($seller, new InAppNotification(
            'OFFER_RECEIVED',
            'Properti Anda Ditawar',
            sprintf(
                '%s menawar "%s" sebesar %s. Tinjau tawaran ini.',
                $buyer->username,
                Str::limit($property->title, 60),
                $this->rupiah($offer->offer_price)
            ),
            route('offers.received', [], false),
            'info'
        ));
    }

    /** Ke buyer: tawarannya diterima seller. */
    public function offerAccepted(Offer $offer, Property $property): void
    {
        $buyer = User::find($offer->buyer_id);
        if (! $buyer) {
            return;
        }

        $message = $offer->counter_price
            ? sprintf(
                'Tawaran balik penjual sebesar %s untuk "%s" Anda terima. Transaksi telah dibuat.',
                $this->rupiah($offer->counter_price),
                Str::limit($property->title, 60)
            )
            : sprintf(
                'Tawaran Anda sebesar %s untuk "%s" diterima penjual. Transaksi telah dibuat.',
                $this->rupiah($offer->offer_price),
                Str::limit($property->title, 60)
            );

        $this->send($buyer, new InAppNotification(
            'OFFER_ACCEPTED',
            'Tawaran Diterima',
            $message,
            route('transactions.index', [], false),
            'success'
        ));
    }

    /** Ke buyer: tawarannya ditolak seller, atau otomatis ditutup karena properti sudah dipesan pembeli lain. */
    public function offerRejected(Offer $offer, Property $property, bool $auto = false): void
    {
        $buyer = User::find($offer->buyer_id);
        if (! $buyer) {
            return;
        }

        $title = Str::limit($property->title, 60);

        if ($auto) {
            $this->send($buyer, new InAppNotification(
                'OFFER_CLOSED',
                'Tawaran Tidak Dilanjutkan',
                sprintf('"%s" sudah dipesan pembeli lain, sehingga tawaran Anda ditutup.', $title),
                route('offers.mine', [], false),
                'warning'
            ));

            return;
        }

        $this->send($buyer, new InAppNotification(
            'OFFER_REJECTED',
            'Tawaran Ditolak',
            sprintf(
                'Tawaran Anda sebesar %s untuk "%s" ditolak penjual.',
                $this->rupiah($offer->offer_price),
                $title
            ),
            route('offers.mine', [], false),
            'danger'
        ));
    }

    /** Ke seller: buyer membatalkan tawarannya. */
    public function offerWithdrawn(Offer $offer, Property $property, User $buyer): void
    {
        $seller = User::find($property->seller_id);
        if (! $seller) {
            return;
        }

        $this->send($seller, new InAppNotification(
            'OFFER_WITHDRAWN',
            'Tawaran Dibatalkan',
            sprintf('%s membatalkan tawarannya untuk "%s".', $buyer->username, Str::limit($property->title, 60)),
            route('offers.received', [], false),
            'info'
        ));
    }

    /** Ke buyer: seller mengirim tawaran balik. */
    public function offerCountered(Offer $offer, Property $property): void
    {
        $buyer = User::find($offer->buyer_id);
        if (! $buyer) {
            return;
        }

        $this->send($buyer, new InAppNotification(
            'OFFER_COUNTERED',
            'Penjual Mengajukan Harga Balik',
            sprintf(
                'Penjual menawarkan %s untuk "%s". Tanggapi dalam 72 jam.',
                $this->rupiah($offer->counter_price),
                Str::limit($property->title, 60)
            ),
            route('offers.mine', [], false),
            'info'
        ));
    }

    /** Ke seller: buyer menolak tawaran balik. */
    public function offerCounterDeclined(Offer $offer, Property $property): void
    {
        $seller = User::find($property->seller_id);
        if (! $seller) {
            return;
        }

        $this->send($seller, new InAppNotification(
            'OFFER_COUNTER_DECLINED',
            'Tawaran Balik Ditolak',
            sprintf('Pembeli menolak tawaran balik Anda untuk "%s".', Str::limit($property->title, 60)),
            route('offers.received', [], false),
            'warning'
        ));
    }

    /** Ke buyer dan seller: tawaran telah kedaluwarsa. */
    public function offerExpired(Offer $offer, Property $property): void
    {
        $buyer = User::find($offer->buyer_id);
        $seller = User::find($property->seller_id);
        $title = Str::limit($property->title, 60);

        if ($buyer) {
            $this->send($buyer, new InAppNotification(
                'OFFER_EXPIRED',
                'Penawaran Kedaluwarsa',
                sprintf('Penawaran Anda untuk "%s" telah melewati masa berlaku 72 jam.', $title),
                route('offers.mine', [], false),
                'warning'
            ));
        }

        if ($seller) {
            $this->send($seller, new InAppNotification(
                'OFFER_EXPIRED',
                'Penawaran Kedaluwarsa',
                sprintf('Penawaran untuk "%s" telah melewati masa berlaku 72 jam.', $title),
                route('offers.received', [], false),
                'warning'
            ));
        }
    }

    /** Ke buyer, seller, dan agent: transaksi dimulai setelah tawaran diterima. */
    public function transactionStarted(Transaction $transaction, Property $property): void
    {
        $buyer = User::find($transaction->buyer_id);
        $seller = User::find($transaction->seller_id);
        $agent = User::find($transaction->agent_id);

        $title = Str::limit($property->title, 60);
        $price = $this->rupiah($transaction->agreed_price);

        if ($buyer) {
            $this->send($buyer, new InAppNotification(
                'TRANSACTION_STARTED',
                'Transaksi Dimulai',
                sprintf(
                    'Transaksi "%s" senilai %s dimulai. Agent %s akan mendampingi Anda. Status: menunggu pembayaran escrow.',
                    $title,
                    $price,
                    $agent?->username ?? '-'
                ),
                route('transactions.index', [], false),
                'success'
            ));
        }

        if ($seller) {
            $this->send($seller, new InAppNotification(
                'TRANSACTION_STARTED',
                'Transaksi Dimulai',
                sprintf(
                    'Anda menerima tawaran %s untuk "%s" senilai %s. Listing kini berstatus Dipesan. Agent %s mendampingi transaksi ini.',
                    $buyer?->username ?? 'pembeli',
                    $title,
                    $price,
                    $agent?->username ?? '-'
                ),
                route('transactions.index', [], false),
                'success'
            ));
        }

        if ($agent) {
            $this->send($agent, new InAppNotification(
                'AGENT_ASSIGNED_TRANSACTION',
                'Anda Ditugaskan pada Transaksi Baru',
                sprintf(
                    'Transaksi "%s" senilai %s antara %s (pembeli) dan %s (penjual) memerlukan pendampingan Anda.',
                    $title,
                    $price,
                    $buyer?->username ?? '-',
                    $seller?->username ?? '-'
                ),
                route('agent.transactions', [], false),
                'info'
            ));
        }
    }

    /** Ke agent pengganti: tugas listing/transaksi dialihkan karena agent sebelumnya dihapus. */
    public function agentTasksReassigned(
        User $replacementAgent,
        string $oldAgentUsername,
        int $listingsCount,
        int $transactionsCount
    ): void {
        $parts = [];
        if ($listingsCount > 0) {
            $parts[] = "{$listingsCount} listing properti";
        }
        if ($transactionsCount > 0) {
            $parts[] = "{$transactionsCount} transaksi aktif";
        }

        if ($parts === []) {
            return;
        }

        $targetRoute = match (true) {
            $listingsCount > 0 && $transactionsCount === 0 => route('agent.listings', [], false),
            $transactionsCount > 0 && $listingsCount === 0 => route('agent.transactions', [], false),
            default => route('agent.dashboard', [], false),
        };

        $this->send($replacementAgent, new InAppNotification(
            'AGENT_TASKS_REASSIGNED',
            'Pengalihan Tugas Agent',
            sprintf(
                'Tugas dari agent %s dialihkan kepada Anda (%s). Silakan periksa antrean Anda.',
                $oldAgentUsername,
                implode(' dan ', $parts)
            ),
            $targetRoute,
            'info'
        ));
    }

    // ---------------------------------------------------------------
    // Internal
    // ---------------------------------------------------------------

    private function rupiah(mixed $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }

    private function usersWithRole(array $roles): Collection
    {
        return User::query()
            ->where('status', 'ACTIVE')
            ->whereHas('roles', fn ($q) => $q
                ->whereIn('role_name', $roles)
                ->where('user_roles.status', 'ACTIVE'))
            ->get();
    }

    private function send(User|Collection $recipients, InAppNotification $notification): void
    {
        try {
            if ($recipients instanceof Collection && $recipients->isEmpty()) {
                return;
            }

            Notification::send($recipients, $notification);
        } catch (Throwable $e) {
            Log::error('Notifikasi gagal dikirim', [
                'key' => $notification->key,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
