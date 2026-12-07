<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('master.role.index');
    }
}
