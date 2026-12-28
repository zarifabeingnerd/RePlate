@extends('layouts.app')

@section('title', 'New food listing')
@section('header', 'New food listing')
@section('subheader', 'Verified recipients near you are told as soon as you publish')
@section('actions')
    <a href="{{ route('donor.listings.bulk') }}" class="btn btn-outline-primary"><i class="bi bi-boxes"></i> Several items? Use bulk</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('donor.listings.store') }}" enctype="multipart/form-data">
        @csrf
        @include('donor.listings._form')
        <button class="btn btn-primary btn-lg w-100">Publish listing</button>
        <div class="text-center mt-2"><a class="small" href="{{ route('donor.listings.index') }}">Cancel</a></div>
    </form>
@endsection
