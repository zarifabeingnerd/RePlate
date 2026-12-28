<?php

namespace App\Http\Controllers\Donor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donor\ListingRequest;
use App\Models\FoodCategory;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/** Bulk donation: several food items sharing one pickup. */
class BulkListingController extends Controller
{
    public function create(Request $request): View
    {
        return view('donor.listings.bulk', [
            'categories' => FoodCategory::active()->get(),
            'user' => $request->user()->load('organization'),
        ]);
    }

    public function store(Request $request, ListingService $listings): RedirectResponse
    {
        abort_unless($request->user()->isDonor() && $request->user()->isActive(), 403);

        $rules = ListingRequest::pickupRules() + ['items' => ['required', 'array', 'min:2', 'max:20']];
        foreach (ListingRequest::itemRules('items.*.') as $field => $rule) {
            $rules[$field] = $rule;
        }

        $validator = Validator::make($request->all(), $rules, [
            'items.min' => 'A bulk donation needs at least two items (use the single form otherwise).',
        ]);
        $validator->after(fn ($v) => ListingRequest::checkShelfLife(
            $v, $request->all(), collect($request->input('items', []))->pluck('food_category_id')->all()
        ));
        $data = $validator->validate();

        $shared = collect($data)->only(array_keys(ListingRequest::pickupRules()))
            ->put('needs_delivery', $request->boolean('needs_delivery'))->all();
        $items = collect($data['items'])->map(fn ($i) => $i + ['dietary_tags' => $i['dietary_tags'] ?? []])->all();

        $created = $listings->createBulk($request->user(), $shared, $items);

        return redirect()->route('donor.listings.index')->with('success', $created->count().' items listed as one bulk donation.');
    }
}
