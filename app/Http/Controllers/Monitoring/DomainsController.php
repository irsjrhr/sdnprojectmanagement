<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DomainsController extends Controller
{
    public function index(): View
    {
        return view('monitoring.domains.index');
    }
}
