<?php

namespace App\Http\Controllers\Donor;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\CertificateService;
use App\Services\ImpactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Donor analytics and impact certificates. */
class ImpactController extends Controller
{
    public function index(Request $request, ImpactService $impact): View
    {
        $donor = $request->user();
        $completed = $impact->donorCompleted($donor);

        return view('donor.impact', [
            'stats' => $impact->forDonor($donor),
            'series' => $impact->monthlySeries($completed, 12),
            'categories' => $impact->categoryBreakdown($completed),
            'certificates' => $donor->certificates()->latest()->get(),
            'rating' => $donor->averageRating(),
        ]);
    }

    public function issue(Request $request, CertificateService $certificates): RedirectResponse
    {
        $data = $request->validate([
            'period_start' => ['required', 'date', 'before_or_equal:period_end'],
            'period_end' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $certificate = $certificates->issue($request->user(), Carbon::parse($data['period_start']), Carbon::parse($data['period_end']));

        return back()->with('success', "Certificate {$certificate->code} issued.");
    }

    public function download(Request $request, Certificate $certificate, CertificateService $certificates): Response
    {
        abort_unless($certificate->user_id === $request->user()->id, 403);

        return $certificates->pdf($certificate)->download("replate-certificate-{$certificate->code}.pdf");
    }
}
