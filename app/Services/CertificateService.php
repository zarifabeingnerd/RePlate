<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Certificate;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Issues verifiable donor impact certificates (PDF).
 */
class CertificateService
{
    public function __construct(private ImpactService $impact) {}

    public function issue(User $donor, CarbonInterface $from, CarbonInterface $to): Certificate
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $totals = $this->impact->totals($this->impact->donorCompleted($donor, $from, $to));

        if ($totals['donations'] === 0) {
            throw new DomainRuleException('No completed donations in this period — nothing to certify yet.');
        }

        do {
            $code = 'RP-'.strtoupper(Str::random(8));
        } while (Certificate::where('code', $code)->exists());

        return Certificate::create([
            'user_id' => $donor->id,
            'code' => $code,
            'period_start' => $from->toDateString(),
            'period_end' => $to->toDateString(),
            'donations_count' => $totals['donations'],
            'meals_saved' => $totals['meals'],
            'weight_kg' => $totals['kg'],
            'co2_kg' => $totals['co2'],
        ]);
    }

    public function pdf(Certificate $certificate)
    {
        return Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate->load('user.organization'),
        ])->setPaper('a4', 'landscape');
    }
}
