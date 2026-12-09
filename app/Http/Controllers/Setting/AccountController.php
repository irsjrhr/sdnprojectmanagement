<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Menampilkan halaman pengaturan profil akun pengguna.
     * @route GET /setting/account (setting.account)
     */
    public function index(): View
    {
        return view('setting.account.index');
    }
}
