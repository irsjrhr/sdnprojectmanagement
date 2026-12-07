<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TrackingVersionController extends Controller
{
    public function index(): View
    {
        return view('workspace.documentation.tracking-version.index');
    }
}
