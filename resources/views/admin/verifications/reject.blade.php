@extends('layouts.app')
@php($reasons = [
    'Document unclear' => 'The document you uploaded is not readable. Please upload a clear copy.',
    'Document expired or invalid' => 'The document you uploaded is expired or not valid. Please upload a current one.',
    'Details do not match' => 'The details in your registration do not match your document. Please correct them and upload it again.',
    'Not an eligible organization' => 'We could not confirm that your organization is eligible to take part in RePlate.',
    'Other' => '',
])
@section('title', 'Reject '.$user->displayName())
@section('back', route('admin.users.review', $user))
@section('header')Reject application: <span class="text-primary">{{ $user->displayName() }}</span>@endsection
@section('subheader', 'Tell the applicant why')

@section('content')
    <div class="note-banner bad"><i class="bi bi-exclamation-triangle"></i><div><strong>The applicant will be told straight away</strong>
        <div>Their account stays closed. They can apply again by uploading a new document.</div></div></div>
    <form method="POST" action="{{ route('admin.users.reject', $user) }}">@csrf
        <div class="card mb-4"><div class="card-body">
            <fieldset class="mb-3"><legend class="h6 mb-2">Reason for rejection</legend>
                @foreach ($reasons as $label => $text)
                    <div class="form-check"><input class="form-check-input" type="radio" name="preset" id="p{{ $loop->index }}" data-fill="#f-reason" data-text="{{ $text }}"><label class="form-check-label" for="p{{ $loop->index }}">{{ $label }}</label></div>
                @endforeach
            </fieldset>
            <x-field name="reason" type="textarea" label="Message to the applicant" required maxlength="255" help="Up to 255 characters." />
        </div></div>
        <button class="btn btn-red">Reject application</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.users.review', $user) }}">Cancel</a>
    </form>
@endsection
