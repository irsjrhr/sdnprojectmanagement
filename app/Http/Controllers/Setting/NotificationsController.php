<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    public function index(): View
    {
        return view('setting.notifications.index');
    }
}
