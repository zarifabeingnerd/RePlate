<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Allocation;
use App\Models\FoodListing;
use App\Models\User;
use App\Services\ImpactService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Platform analytics and CSV report exports. */
class AnalyticsController extends Controller
{
    public function index(ImpactService $impact): View
    {
        $completed = $impact->allCompletedWithListings();

        return view('admin.analytics', [
            'stats' => $impact->platform(),
            'series' => $impact->monthlySeries($completed, 12),
            'categories' => $impact->categoryBreakdown($completed),
            'topDonors' => $impact->topDonors(10),
            'avgPickupMinutes' => $this->avgCompletionMinutes(),
        ]);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = $request->date('from');
        $to = $request->date('to')?->endOfDay();

        [$headers, $rows] = match ($type) {
            'donations' => [
                ['Allocation ID', 'Listing', 'Category', 'Donor', 'Recipient', 'Quantity', 'Method', 'Status', 'Meals', 'Kg', 'CO2e kg', 'Allocated at', 'Completed at'],
                Allocation::with('listing.category', 'listing.donor.organization', 'recipient.organization')
                    ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
                    ->orderBy('id')->lazy()->map(fn (Allocation $a) => [
                        $a->id, $a->listing->title, $a->listing->category->name, $a->listing->donor->displayName(),
                        $a->recipient->displayName(), $a->quantity.' '.$a->listing->unit->value, $a->fulfillment_method->value,
                        $a->status->value, $a->meals_saved, $a->weight_kg, $a->co2_kg, $a->created_at, $a->completed_at,
                    ]),
            ],
            'listings' => [
                ['ID', 'Title', 'Donor', 'Category', 'Quantity', 'Remaining', 'Unit', 'Status', 'Expires', 'Created'],
                FoodListing::withTrashed()->with('donor.organization', 'category')
                    ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
                    ->orderBy('id')->lazy()->map(fn (FoodListing $l) => [
                        $l->id, $l->title, $l->donor->displayName(), $l->category->name, $l->quantity, $l->quantity_remaining,
                        $l->unit->value, $l->status->value, $l->expires_at, $l->created_at,
                    ]),
            ],
            'users' => [
                ['ID', 'Name', 'Organization', 'Role', 'Status', 'Email', 'Phone', 'Joined'],
                User::with('organization')
                    ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
                    ->orderBy('id')->lazy()->map(fn (User $u) => [
                        $u->id, $u->name, $u->organization?->name, $u->role->value, $u->status->value, $u->email, $u->phone, $u->created_at,
                    ]),
            ],
            default => abort(404),
        };

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, "replate-{$type}-".now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function avgCompletionMinutes(): ?int
    {
        $rows = Allocation::completed()->whereNotNull('completed_at')->latest('completed_at')->limit(500)->get(['created_at', 'completed_at']);
        if ($rows->isEmpty()) {
            return null;
        }

        return (int) round($rows->avg(fn ($a) => $a->created_at->diffInMinutes($a->completed_at)));
    }
}
