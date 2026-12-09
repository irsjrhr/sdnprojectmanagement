<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    /**
     * Menampilkan halaman pengaturan preferensi notifikasi pengguna dan sistem.
     * @route GET /setting/notifications (setting.notifications)
     */
    public function index(): View
    {
        return view('setting.notifications.index');
    }
}
