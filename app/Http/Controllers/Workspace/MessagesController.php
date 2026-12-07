<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessagesController extends Controller
{
    public function index(Request $request): View
    {
        return view('workspace.messages.index', [
            'activeUser' => $request->query('user', 'michael'),
        ]);
    }
}
