<?php

namespace Tests\Unit;

use App\Services\MatchingService;
use App\Support\Geo;
use Tests\TestCase;

class GeoAndScoringTest extends TestCase
{
    public function test_haversine_distance_between_gulshan_and_dhanmondi(): void
    {
        // Roughly 6.3 km apart.
        $d = Geo::distanceKm(23.7925, 90.4078, 23.7461, 90.3742);
        $this->assertEqualsWithDelta(6.2, $d, 0.4);
        $this->assertNull(Geo::distanceKm(null, 90.0, 23.0, 90.0));
    }

    public function test_priority_score_prefers_high_priority_close_recipients_with_little_recent_food(): void
    {
        $m = new MatchingService;

        $shelterNear = $m->score(5, 1.0, 0, 100, 0.5);
        $individualFar = $m->score(2, 9.0, 0, 100, 0.5);
        $alreadyFed = $m->score(5, 1.0, 300, 100, 0.5);

        $this->assertGreaterThan($individualFar, $shelterNear);
        $this->assertGreaterThan($alreadyFed, $shelterNear, 'Fairness: recipients who received a lot recently rank lower.');
        $this->assertLessThanOrEqual(100, $shelterNear);
        $this->assertGreaterThanOrEqual(0, $individualFar);
    }
}
