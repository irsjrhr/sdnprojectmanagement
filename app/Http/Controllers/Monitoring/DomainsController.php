<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DomainsController extends Controller
{
    /**
     * Menampilkan halaman pemantauan domain dan sertifikat SSL.
     * @route GET /monitoring/domains (monitoring.domains)
     */
    public function index(): View
    {
        return view('monitoring.domains.index');
    }
}
