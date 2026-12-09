<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccountSecurityController extends Controller
{
    /**
     * Menampilkan halaman pengaturan keamanan akun pribadi (password & sesi).
     * @route GET /setting/account-security (setting.account-security)
     */
    public function index(): View
    {
        return view('setting.account-security.index');
    }
}
