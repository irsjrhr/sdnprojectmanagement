<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryStatusController extends Controller
{
    public function index(Request $request): View
    {
        return view('workspace.category-status.index', [
            'status' => $request->query('status', 'all'),
        ]);
    }
}
