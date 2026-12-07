<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TrafficController extends Controller
{
    public function index(): View
    {
        return view('monitoring.traffic.index');
    }
}
