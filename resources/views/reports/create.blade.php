@extends('layouts.app')
@section('title', 'Report a problem')
@section('header', 'Report a problem')
@section('subheader', 'Fraud, food-safety issues, no-shows or abuse are reviewed by administrators.')
@section('content')
<div class="card" style="max-width: 680px"><div class="card-body">
    <form method="POST" action="{{ route('reports.store') }}">@csrf
        @if ($allocation)<input type="hidden" name="allocation_id" value="{{ $allocation->id }}">@endif
        @if ($listing)<input type="hidden" name="food_listing_id" value="{{ $listing->id }}"><p class="small">About listing: <strong>{{ $listing->title }}</strong></p>@endif
        <x-select name="reason" label="What happened?" :options="\App\Enums\ReportReason::options()" placeholder="Choose…" required />
        @if ($people->isNotEmpty())
            <x-select name="reported_user_id" label="Who is this about? (optional)" :options="$people->mapWithKeys(fn ($u) => [$u->id => $u->displayName().' ('.$u->role->label().')'])->all()" placeholder="Not about a specific person" />
        @endif
        <x-field name="description" label="Details" type="textarea" rows="5" required minlength="10" maxlength="3000" help="Include times, what you observed and any steps you already took." />
        <button class="btn btn-danger">Submit report</button>
    </form>
</div></div>
@endsection
