<?php

/*
|--------------------------------------------------------------------------
| RePlate domain configuration
|--------------------------------------------------------------------------
|
| Business rules that drive matching, fair allocation, pickup verification
| and impact calculation. Every value can be overridden from .env so the
| platform can be tuned without code changes.
|
*/

return [

    'allocation' => [
        // New listings collect claim requests for this many minutes before
        // they are allocated by priority score (fair distribution window).
        'claim_window_minutes' => (int) env('REPLATE_CLAIM_WINDOW_MINUTES', 10),

        // Listings that expire sooner than this skip the window and are
        // allocated instantly (first come, still capacity-capped).
        'urgent_threshold_minutes' => (int) env('REPLATE_URGENT_THRESHOLD_MINUTES', 120),

        // How far back we look when measuring what a recipient already got.
        'fairness_lookback_days' => (int) env('REPLATE_FAIRNESS_LOOKBACK_DAYS', 7),

        // How long a recipient (or rider) has to collect after allocation.
        'pickup_window_minutes' => (int) env('REPLATE_PICKUP_WINDOW_MINUTES', 90),

        // Priority score weights (sum need not be 1; they are relative).
        'weights' => [
            'priority_level' => 30, // recipient priority 1..5 (shelters/NGOs higher)
            'distance' => 25,       // closer is better
            'fairness' => 30,       // received less recently is better
            'waiting' => 15,        // requested earlier within the window
        ],
    ],

    'matching' => [
        'radius_km' => (float) env('REPLATE_MATCH_RADIUS_KM', 10),
        'notify_top' => (int) env('REPLATE_MATCH_NOTIFY_TOP', 5),
        'rider_radius_km' => (float) env('REPLATE_RIDER_RADIUS_KM', 15),
    ],

    'otp' => [
        'length' => 6,
        'max_attempts' => (int) env('REPLATE_OTP_MAX_ATTEMPTS', 5),
        // Codes stay valid until the pickup deadline plus this grace period.
        'grace_minutes' => (int) env('REPLATE_OTP_GRACE_MINUTES', 30),
    ],

    'impact' => [
        // Default edible weight of one meal/serving in kg (used when the
        // category does not override it).
        'kg_per_meal' => 0.4,
        // Default kg CO2-equivalent avoided per kg of food rescued.
        'co2_per_kg' => 2.5,
    ],

    'rewards' => [
        'points_per_delivery' => 10,
        'points_per_km' => 1,
    ],

    'uploads' => [
        'max_image_kb' => 4096,
        'max_document_kb' => 5120,
        'max_images_per_listing' => 4,
    ],

    // Default map centre (Dhaka) when a user has no saved location.
    'map' => [
        'default_lat' => 23.7808,
        'default_lng' => 90.4006,
        'default_zoom' => 12,
    ],
];
