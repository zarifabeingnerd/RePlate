<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\FraudReport;
use App\Notifications\ReportUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FraudReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'active');

        return view('admin.reports.index', [
            'reports' => FraudReport::with('reporter', 'reportedUser', 'listing')
                ->when($status === 'active', fn ($q) => $q->whereIn('status', ['open', 'investigating']))
                ->when(! in_array($status, ['active', 'all'], true), fn ($q) => $q->where('status', $status))
                ->latest()->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(FraudReport $report): View
    {
        $report->load('reporter', 'reportedUser.organization', 'listing', 'allocation', 'handler');

        return view('admin.reports.show', [
            'report' => $report,
            'priorReports' => $report->reported_user_id
                ? FraudReport::where('reported_user_id', $report->reported_user_id)->whereKeyNot($report->id)->count() : 0,
        ]);
    }

    public function update(Request $request, FraudReport $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ReportStatus::class)],
            'resolution_notes' => ['nullable', 'required_if:status,resolved,dismissed', 'string', 'max:2000'],
        ]);

        $report->status = ReportStatus::from($data['status']);
        $report->resolution_notes = $data['resolution_notes'] ?? $report->resolution_notes;
        $report->handled_by = $request->user()->id;
        $report->resolved_at = in_array($report->status, [ReportStatus::Resolved, ReportStatus::Dismissed], true) ? now() : null;
        $report->save();

        $report->reporter->notify(new ReportUpdated($report));

        return back()->with('success', 'Report updated.');
    }
}
