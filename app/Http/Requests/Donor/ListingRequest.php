<?php

namespace App\Http\Requests\Donor;

use App\Enums\QuantityUnit;
use App\Enums\StorageCondition;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation for single listings, including food-safety checks:
 *  - expiry must be in the future (≥ 30 min) and within 72 h;
 *  - preparation time cannot be in the future;
 *  - expiry may not exceed the category's recommended shelf life from
 *    preparation (e.g. cooked meals ≤ 6 h at room temperature).
 */
class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDonor() && $this->user()->isActive();
    }

    public function rules(): array
    {
        $maxKb = config('replate.uploads.max_image_kb');
        $maxImages = config('replate.uploads.max_images_per_listing');

        return array_merge(self::itemRules(), self::pickupRules(), [
            'images' => ['nullable', 'array', 'max:'.$maxImages],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
        ]);
    }

    public static function itemRules(string $prefix = ''): array
    {
        return [
            $prefix.'food_category_id' => ['required', Rule::exists('food_categories', 'id')->where('is_active', true)],
            $prefix.'title' => ['required', 'string', 'max:120'],
            $prefix.'description' => ['nullable', 'string', 'max:2000'],
            $prefix.'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            $prefix.'unit' => ['required', Rule::enum(QuantityUnit::class)],
            $prefix.'storage_condition' => ['required', Rule::enum(StorageCondition::class)],
            $prefix.'dietary_tags' => ['nullable', 'array'],
            $prefix.'dietary_tags.*' => [Rule::in(array_keys(FoodListing::DIETARY_TAGS))],
            $prefix.'allergens' => ['nullable', 'string', 'max:500'],
        ];
    }

    public static function pickupRules(): array
    {
        return [
            'prepared_at' => ['nullable', 'date', 'before_or_equal:now'],
            'expires_at' => ['required', 'date', 'after:'.now()->addMinutes(30)->toDateTimeString(), 'before:'.now()->addHours(72)->toDateTimeString()],
            'needs_delivery' => ['nullable', 'boolean'],
            'pickup_address' => ['required', 'string', 'max:255'],
            'pickup_instructions' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'expires_at.after' => 'Expiry must be at least 30 minutes from now.',
            'expires_at.before' => 'Listings can be at most 72 hours ahead.',
            'latitude.required' => 'Pick the pickup location on the map.',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => self::checkShelfLife($v, $this->all())];
    }

    /** Shared food-safety check (also used by bulk listings). */
    public static function checkShelfLife(Validator $v, array $data, ?array $categoryIds = null): void
    {
        if ($v->errors()->isNotEmpty() || empty($data['expires_at'])) {
            return;
        }
        $expires = Carbon::parse($data['expires_at']);
        $prepared = ! empty($data['prepared_at']) ? Carbon::parse($data['prepared_at']) : now();
        $ids = $categoryIds ?? [$data['food_category_id'] ?? null];

        foreach (FoodCategory::whereIn('id', array_filter($ids))->get() as $category) {
            if ($category->max_shelf_hours && $prepared->copy()->addHours($category->max_shelf_hours)->lt($expires)) {
                $v->errors()->add('expires_at', "For food-safety, {$category->name} should be consumed within {$category->max_shelf_hours} hours of preparation. Shorten the expiry time.");
            }
        }
    }

    /** Fields for ListingService (images handled separately). */
    public function listingData(): array
    {
        return collect($this->validated())->except('images')->merge([
            'needs_delivery' => $this->boolean('needs_delivery'),
            'dietary_tags' => $this->input('dietary_tags', []),
        ])->all();
    }
}
