<?php

namespace App\Providers;

use App\Contracts\SmsGateway;
use App\Models\Allocation;
use App\Models\DeliveryTask;
use App\Models\FoodListing;
use App\Models\User;
use App\Policies\AllocationPolicy;
use App\Policies\DeliveryTaskPolicy;
use App\Policies\FoodListingPolicy;
use App\Services\Sms\LogSmsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, fn () => match (config('services.sms.driver')) {
            // Add real providers here, e.g. 'bulksmsbd' => new BulkSmsBdGateway(...).
            default => new LogSmsGateway,
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(FoodListing::class, FoodListingPolicy::class);
        Gate::policy(Allocation::class, AllocationPolicy::class);
        Gate::policy(DeliveryTask::class, DeliveryTaskPolicy::class);
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // `composer dev` also closes claim windows and expires food.
        if ($this->app->runningInConsole()) {
            DevCommands::artisan('schedule:work', 'scheduler');
        }

        // Sensitive endpoints.
        RateLimiter::for('otp', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('claims', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('messages', fn (Request $r) => Limit::perMinute(30)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('live', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id ?: $r->ip()));
    }
}
