{{--
    Shared fields for single-listing create/edit. Expects $listing and $categories.
    The parent must open <form ... enctype="multipart/form-data">.
--}}
@php
    $fmt = fn ($d) => $d ? $d->format('Y-m-d\TH:i') : null;
    $tags = old('dietary_tags', $listing->dietary_tags ?? []);
    $maxImages = config('replate.uploads.max_images_per_listing', 4);
    $categoryOptions = $categories->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->max_shelf_hours ? ' (safe ≤ '.$c->max_shelf_hours.' h)' : '')])->all();
@endphp

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><strong>What are you donating?</strong></div>
            <div class="card-body">
                <x-select name="food_category_id" label="Category" :options="$categoryOptions" :value="$listing->food_category_id" placeholder="Choose a category" required />
                <x-field name="title" label="Title" :value="$listing->title" maxlength="120" required placeholder="e.g. Chicken biryani, 20 boxes" />
                <x-field name="description" label="Description" type="textarea" :value="$listing->description" maxlength="2000" />
                <div class="row">
                    <div class="col-sm-6"><x-field name="quantity" label="Quantity" type="number" min="1" max="10000" :value="$listing->quantity" required /></div>
                    <div class="col-sm-6"><x-select name="unit" label="Unit" :options="\App\Enums\QuantityUnit::options()" :value="$listing->unit" required /></div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><strong><i class="bi bi-shield-check"></i> Food safety</strong></div>
            <div class="card-body">
                <x-select name="storage_condition" label="Storage condition" :options="\App\Enums\StorageCondition::options()" :value="$listing->storage_condition" required />
                <div class="row">
                    <div class="col-sm-6"><x-field name="prepared_at" label="Prepared at" type="datetime-local" :value="$fmt($listing->prepared_at)" help="Leave blank if just prepared." /></div>
                    <div class="col-sm-6"><x-field name="expires_at" label="Safe to eat until" type="datetime-local" :value="$fmt($listing->expires_at)" required help="30 min – 72 h from now, within the category's shelf life." /></div>
                </div>
                <x-field name="allergens" label="Allergens" :value="$listing->allergens" maxlength="500" placeholder="e.g. peanuts, gluten, shellfish" />
                <div class="mb-1"><span class="form-label">Dietary tags</span></div>
                <div class="d-flex flex-wrap gap-3 mb-2">
                    @foreach (\App\Models\FoodListing::DIETARY_TAGS as $key => $label)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="dietary_tags[]" value="{{ $key }}" id="tag-{{ $key }}" @checked(in_array($key, $tags, true))>
                            <label class="form-check-label" for="tag-{{ $key }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </div>
                @error('dietary_tags.*')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><strong>Photos</strong> <span class="text-muted small">(up to {{ $maxImages }})</span></div>
            <div class="card-body">
                @if ($listing->exists && $listing->images->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach ($listing->images as $img)
                            <img src="{{ $img->url() }}" alt="" class="rounded border" style="width: 96px; height: 96px; object-fit: cover;">
                        @endforeach
                    </div>
                    <div class="form-text mb-2">New photos are added to the existing ones.</div>
                @endif
                <input type="file" name="images[]" accept="image/*" multiple class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror">
                @error('images')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @error('images.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">JPG, PNG or WebP.</div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel-sand mb-4">
            <h2 class="h5"><i class="bi bi-lightbulb text-amber"></i> Before you publish</h2>
            <ul class="small mb-0 ps-3 d-grid gap-1">
                <li>Only list food you would serve yourself.</li>
                <li>The safe-until time cannot be longer than the category's shelf life.</li>
                <li>Always declare allergens, even in small amounts.</li>
                <li>Pack food in clean, closed containers with a label.</li>
            </ul>
        </div>
        <div class="card mb-4">
            <div class="card-header"><strong>Pickup</strong></div>
            <div class="card-body">
                <x-location-picker addressName="pickup_address" addressLabel="Pickup address"
                                   :address="$listing->pickup_address" :lat="$listing->latitude" :lng="$listing->longitude" />
                <x-field name="pickup_instructions" label="Pickup instructions" type="textarea" :value="$listing->pickup_instructions" maxlength="1000" placeholder="e.g. Back entrance, ask for the kitchen manager" />
                <div class="form-check">
                    <input type="hidden" name="needs_delivery" value="0">
                    <input class="form-check-input" type="checkbox" name="needs_delivery" value="1" id="needs_delivery" @checked(old('needs_delivery', $listing->needs_delivery))>
                    <label class="form-check-label" for="needs_delivery">Request a volunteer rider for delivery</label>
                </div>
            </div>
        </div>
    </div>
</div>
