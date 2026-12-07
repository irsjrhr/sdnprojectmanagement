<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class UsersController extends Controller
{
    public function index(): View
    {
        return view('master.users.index');
    }
}
