<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\ImpactService;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Public landing page with live platform impact numbers. */
    public function index(ImpactService $impact): View
    {
        return view('welcome', ['stats' => $impact->totals($impact->allCompletedWithListings())]);
    }

    /** Public certificate verification (trust & transparency). */
    public function verifyCertificate(string $code): View
    {
        $certificate = Certificate::with('user.organization')->where('code', strtoupper($code))->first();

        return view('certificates.verify', compact('certificate', 'code'));
    }
}
