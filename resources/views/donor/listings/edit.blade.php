@extends('layouts.app')

@section('title', 'Edit '.$listing->title)
@section('header', 'Edit listing')
@section('subheader', $listing->title)

@section('content')
    <form method="POST" action="{{ route('donor.listings.update', $listing) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('donor.listings._form')
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-save"></i> Save changes</button>
            <a href="{{ route('donor.listings.show', $listing) }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </form>
@endsection
