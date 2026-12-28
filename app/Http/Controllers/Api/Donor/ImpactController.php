<?php

namespace App\Http\Controllers\Api\Donor;

use App\Http\Controllers\Api\AllocationController;
use App\Http\Controllers\Controller;
use App\Http\Resources\AllocationResource;
use App\Http\Resources\ListingResource;
use App\Models\Allocation;
use App\Models\Certificate;
use App\Models\FoodListing;
use App\Services\CertificateService;
use App\Services\ImpactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Donor home, handovers, impact numbers and CSR certificates. */
class ImpactController extends Controller
{
    public function home(Request $request, ImpactService $impact): JsonResponse
    {
        $donor = $request->user();

        return response()->json(['data' => [
            'stats' => $impact->forDonor($donor),
            'active' => ListingResource::collection(FoodListing::where('donor_id', $donor->id)->claimable()
                ->with('category', 'images', 'donor.organization')
                ->withCount(['claims as pending_claims_count' => fn ($q) => $q->where('status', 'pending')])
                ->orderBy('expires_at')->limit(6)->get()),
            'handovers' => AllocationResource::collection($this->handoversOf($donor->id)->open()->orderBy('pickup_deadline')->limit(8)->get()),
        ]]);
    }

    public function handovers(Request $request): JsonResponse
    {
        $base = $this->handoversOf($request->user()->id);

        return response()->json(['data' => [
            'open' => AllocationResource::collection((clone $base)->open()->orderBy('pickup_deadline')->get()),
            'recent' => AllocationResource::collection((clone $base)->whereNotIn('status', ['awaiting_pickup', 'awaiting_rider', 'rider_assigned', 'in_transit'])
                ->latest('updated_at')->limit(20)->get()),
        ]]);
    }

    public function impact(Request $request, ImpactService $impact): JsonResponse
    {
        $donor = $request->user();
        $completed = $impact->donorCompleted($donor);

        return response()->json(['data' => [
            'stats' => $impact->forDonor($donor),
            'series' => $impact->monthlySeries($completed, 6),
            'categories' => $impact->categoryBreakdown($completed),
            'certificates' => $donor->certificates()->latest()->get()->map(fn (Certificate $c) => $this->present($c)),
        ]]);
    }

    public function issue(Request $request, CertificateService $certificates): JsonResponse
    {
        $data = $request->validate([
            'period_start' => ['required', 'date', 'before_or_equal:period_end'],
            'period_end' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $certificate = $certificates->issue($request->user(), Carbon::parse($data['period_start']), Carbon::parse($data['period_end']));

        return response()->json(['message' => "Certificate {$certificate->code} issued.", 'data' => $this->present($certificate)], 201);
    }

    public function download(Request $request, Certificate $certificate, CertificateService $certificates): Response
    {
        abort_unless($certificate->user_id === $request->user()->id, 403);

        return $certificates->pdf($certificate)->download("replate-certificate-{$certificate->code}.pdf");
    }

    private function handoversOf(int $donorId)
    {
        return Allocation::with(AllocationController::WITH)->whereHas('listing', fn ($q) => $q->where('donor_id', $donorId));
    }

    private function present(Certificate $c): array
    {
        return [
            'id' => $c->id,
            'code' => $c->code,
            'period_start' => $c->period_start->toDateString(),
            'period_end' => $c->period_end->toDateString(),
            'donations' => $c->donations_count,
            'meals_saved' => $c->meals_saved,
            'weight_kg' => $c->weight_kg,
            'co2_kg' => $c->co2_kg,
            'verify_url' => route('certificates.verify', $c->code),
        ];
    }
}
