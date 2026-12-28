{{-- One bulk-donation item row. Expects $index (int or "__INDEX__"), $categoryOptions. --}}
@php
    $p = "items[{$index}]";
    $tags = (array) old("items.{$index}.dietary_tags", []);
@endphp
<div class="card mb-3" data-repeater-item>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small text-muted text-uppercase">Item</strong>
            <button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-x-lg"></i> Remove</button>
        </div>
        <div class="row">
            <div class="col-md-6"><x-select :name="$p.'[food_category_id]'" label="Category" :options="$categoryOptions" placeholder="Choose a category" required /></div>
            <div class="col-md-6"><x-field :name="$p.'[title]'" label="Title" maxlength="120" required /></div>
            <div class="col-sm-4"><x-field :name="$p.'[quantity]'" label="Quantity" type="number" min="1" max="10000" required /></div>
            <div class="col-sm-4"><x-select :name="$p.'[unit]'" label="Unit" :options="\App\Enums\QuantityUnit::options()" required /></div>
            <div class="col-sm-4"><x-select :name="$p.'[storage_condition]'" label="Storage" :options="\App\Enums\StorageCondition::options()" required /></div>
            <div class="col-md-6"><x-field :name="$p.'[description]'" label="Description" maxlength="2000" /></div>
            <div class="col-md-6"><x-field :name="$p.'[allergens]'" label="Allergens" maxlength="500" placeholder="e.g. peanuts, gluten" /></div>
        </div>
        <div class="d-flex flex-wrap gap-3">
            @foreach (\App\Models\FoodListing::DIETARY_TAGS as $key => $label)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="{{ $p }}[dietary_tags][]" value="{{ $key }}" id="tag-{{ $index }}-{{ $key }}" @checked(in_array($key, $tags, true))>
                    <label class="form-check-label" for="tag-{{ $index }}-{{ $key }}">{{ $label }}</label>
                </div>
            @endforeach
        </div>
    </div>
</div>
