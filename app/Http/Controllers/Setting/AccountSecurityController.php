<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccountSecurityController extends Controller
{
    public function index(): View
    {
        return view('setting.account-security.index');
    }
}
