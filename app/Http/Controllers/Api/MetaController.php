<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrganizationType;
use App\Enums\QuantityUnit;
use App\Enums\RecurrenceFrequency;
use App\Enums\ReportReason;
use App\Enums\StorageCondition;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\RiderProfile;
use App\Models\VerificationRequest;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;

class MetaController extends Controller
{
    /** Form options, so the app never hardcodes lists the server owns. */
    public function __invoke(): JsonResponse
    {
        $types = OrganizationType::options();

        return response()->json(['data' => [
            'categories' => FoodCategory::active()->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'max_shelf_hours' => $c->max_shelf_hours]),
            'units' => QuantityUnit::options(),
            'storage' => StorageCondition::options(),
            'dietary_tags' => FoodListing::DIETARY_TAGS,
            'frequencies' => RecurrenceFrequency::options(),
            'donor_types' => array_intersect_key($types, array_flip(RegistrationService::DONOR_TYPES)),
            'recipient_types' => array_intersect_key($types, array_flip(RegistrationService::RECIPIENT_TYPES)),
            'types_with_organization' => RegistrationService::ORG_TYPES,
            'vehicles' => RiderProfile::VEHICLES,
            'document_types' => VerificationRequest::DOCUMENT_TYPES,
            'report_reasons' => ReportReason::options(),
            'audiences' => Announcement::AUDIENCES,
            'otp_length' => config('replate.otp.length'),
            'match_radius_km' => config('replate.matching.radius_km'),
            'urgent_minutes' => config('replate.allocation.urgent_threshold_minutes'),
            'max_images' => config('replate.uploads.max_images_per_listing'),
            'map' => config('replate.map'),
        ]]);
    }
}
