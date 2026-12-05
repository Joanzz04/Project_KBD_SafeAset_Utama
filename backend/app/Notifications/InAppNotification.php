<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi di dalam aplikasi (lonceng). Satu kelas dipakai untuk semua jenis kejadian;
 * teks dan tautan disusun oleh App\Services\Notifier.
 *
 * Sengaja tanpa ShouldQueue: langsung ditulis ke tabel `notifications`, tidak butuh queue worker.
 */
class InAppNotification extends Notification
{
    public function __construct(
        public string $key,              // jenis kejadian, mis. SELLER_APPROVED
        public string $title,
        public string $message,
        public ?string $url = null,      // path relatif, mis. /properties/create
        public string $level = 'info',   // success | info | warning | danger
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'key'     => $this->key,
            'title'   => $this->title,
            'message' => $this->message,
            'url'     => $this->url,
            'level'   => $this->level,
        ];
    }
}
