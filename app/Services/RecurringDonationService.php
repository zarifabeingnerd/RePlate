<?php

namespace App\Services;

use App\Enums\RecurrenceFrequency;
use App\Models\RecurringDonation;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Generates listings from recurring donation templates.
 */
class RecurringDonationService
{
    public function __construct(private ListingService $listings) {}

    public function nextRun(RecurringDonation $rd, ?CarbonInterface $after = null): ?Carbon
    {
        $after = Carbon::instance($after ?? now());
        [$h, $m] = array_map('intval', explode(':', substr((string) $rd->publish_time, 0, 5)));

        for ($i = 0; $i <= 7; $i++) {
            $candidate = $after->copy()->startOfDay()->addDays($i)->setTime($h, $m);
            if ($candidate->lessThanOrEqualTo($after)) {
                continue;
            }
            if ($rd->frequency === RecurrenceFrequency::Daily
                || in_array($candidate->dayOfWeek, array_map('intval', $rd->days_of_week ?? []), true)) {
                return $candidate;
            }
        }

        return null;
    }

    public function schedule(RecurringDonation $rd): void
    {
        $rd->next_run_at = $rd->is_active ? $this->nextRun($rd) : null;
        $rd->save();
    }

    /** Publish every due template. Returns the number of listings created. */
    public function runDue(): int
    {
        $due = RecurringDonation::with('donor')->where('is_active', true)
            ->whereNotNull('next_run_at')->where('next_run_at', '<=', now())->get();

        $count = 0;
        foreach ($due as $rd) {
            if ($rd->donor->isActive()) {
                $this->listings->create($rd->donor, [
                    'food_category_id' => $rd->food_category_id,
                    'title' => $rd->title,
                    'description' => $rd->description,
                    'quantity' => $rd->quantity,
                    'unit' => $rd->unit,
                    'storage_condition' => $rd->storage_condition,
                    'prepared_at' => now(),
                    'expires_at' => now()->addHours($rd->shelf_life_hours),
                    'needs_delivery' => $rd->needs_delivery,
                    'pickup_address' => $rd->pickup_address,
                    'latitude' => $rd->latitude,
                    'longitude' => $rd->longitude,
                ], recurring: $rd);
                $count++;
            }

            $rd->last_run_at = now();
            $rd->next_run_at = $this->nextRun($rd, now());
            $rd->save();
        }

        return $count;
    }
}
