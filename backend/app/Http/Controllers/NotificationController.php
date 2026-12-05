<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Daftar semua notifikasi milik pengguna yang sedang login. */
    public function index(Request $request)
    {
        $notifications = $request->user()
            ->notifications()
            ->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    /** Tandai satu notifikasi sudah dibaca, lalu arahkan ke tautannya. */
    public function open(Request $request, string $id)
    {
        // Dibatasi ke notifikasi milik pengguna sendiri.
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // Hanya path internal; tolak URL eksternal atau protocol-relative (//...).
        if (is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return redirect($url);
        }

        return redirect()->route('notifications.index');
    }

    /** Tandai semua notifikasi sudah dibaca. */
    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
