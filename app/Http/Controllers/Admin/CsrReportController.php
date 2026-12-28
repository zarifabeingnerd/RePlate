<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\User;
use App\Services\CertificateService;
use App\Services\ImpactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** CSR reports: the donor impact certificates, issued and downloaded by an administrator. */
class CsrReportController extends Controller
{
    public function index(Request $request, ImpactService $impact): View
    {
        $request->validate([
            'donor' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $donors = User::role(UserRole::Donor)->with('organization')->get()->sortBy(fn (User $u) => $u->displayName(), SORT_NATURAL | SORT_FLAG_CASE);
        $donor = $donors->firstWhere('id', $request->integer('donor')) ?? ($impact->topDonors(1)[0]['user'] ?? $donors->first());
        $from = $request->date('from') ?? now()->startOfYear();
        $to = $request->date('to') ?? now();

        return view('admin.csr.index', [
            'donors' => $donors,
            'donor' => $donor,
            'from' => $from,
            'to' => $to,
            'totals' => $donor ? $impact->totals($impact->donorCompleted($donor, $from->copy()->startOfDay(), $to->copy()->endOfDay())) : null,
            'latest' => Certificate::with('user.organization')->latest('id')->first(),
            'reports' => Certificate::with('user.organization')->latest('id')->paginate(10)->withQueryString(),
        ]);
    }

    public function store(Request $request, CertificateService $certificates): RedirectResponse
    {
        $data = $request->validate([
            'donor' => ['required', Rule::exists('users', 'id')->where('role', UserRole::Donor->value)],
            'from' => ['required', 'date', 'before_or_equal:to'],
            'to' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $report = $certificates->issue(User::findOrFail($data['donor']), Carbon::parse($data['from']), Carbon::parse($data['to']));

        return redirect()->route('admin.csr.index', $data)->with('success', "CSR report {$report->code} generated.");
    }

    public function download(Certificate $certificate, CertificateService $certificates): Response
    {
        return $certificates->pdf($certificate)->download("replate-csr-report-{$certificate->code}.pdf");
    }
}
