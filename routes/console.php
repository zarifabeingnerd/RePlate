<?php

use App\Services\AllocationService;
use App\Services\ExpiryService;
use App\Services\RecurringDonationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| RePlate automation. Run the scheduler with `php artisan schedule:work`
| locally, or a cron entry calling `php artisan schedule:run` every minute.
*/

Artisan::command('replate:allocate', function (AllocationService $service) {
    $this->info('Closed claim windows: '.$service->processDueListings());
})->purpose('Allocate listings whose fair-distribution claim window has ended');

Artisan::command('replate:expire', function (ExpiryService $service) {
    $r = $service->run();
    $this->info("Expired listings: {$r['listings']}, claims: {$r['claims']}, failed allocations: {$r['allocations']}");
})->purpose('Expire listings, stale claims and uncollected allocations');

Artisan::command('replate:recurring', function (RecurringDonationService $service) {
    $this->info('Recurring listings published: '.$service->runDue());
})->purpose('Publish due recurring donations');

Schedule::command('replate:allocate')->everyMinute()->withoutOverlapping();
Schedule::command('replate:expire')->everyMinute()->withoutOverlapping();
Schedule::command('replate:recurring')->everyMinute()->withoutOverlapping();
