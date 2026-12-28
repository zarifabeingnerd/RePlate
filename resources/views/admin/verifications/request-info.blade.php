{{-- The backend has no "information requested" step, so this opens an email draft instead of pretending to send. --}}
@extends('layouts.app')
@section('title', 'Request information')
@section('back', route('admin.users.review', $user))
@section('header')Request information: <span class="text-primary">{{ $user->displayName() }}</span>@endsection
@section('subheader', 'Ask the applicant for anything that is missing')

@section('content')
    <form data-mail-draft="{{ $user->email }}" data-subject="RePlate: we need more information" data-name="{{ $user->name }}">
        <div class="card mb-4"><div class="card-body">
            <fieldset class="mb-3"><legend class="h6 mb-2">What do you need?</legend>
                @foreach (['Proof of address', 'A clearer copy of your document', 'Registration certificate or trade licence', 'Identity document of the contact person', 'Food handling or storage details'] as $item)
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="items" value="{{ $item }}" id="i{{ $loop->index }}"><label class="form-check-label" for="i{{ $loop->index }}">{{ $item }}</label></div>
                @endforeach
            </fieldset>
            <x-field name="message" type="textarea" label="Message" required maxlength="1000" value="Thank you for registering with RePlate. We need a little more information before we can approve your account." />
            <div style="max-width: 240px"><x-field name="deadline" type="date" label="Reply by (optional)" min="{{ now()->toDateString() }}" /></div>
            <p class="small text-muted mb-0"><i class="bi bi-info-circle"></i> This opens a draft in your email app, addressed to {{ $user->email }}. RePlate does not send or record the request, and the application stays pending.</p>
        </div></div>
        <button class="btn btn-coral">Open email draft</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.users.review', $user) }}">Cancel</a>
    </form>
@endsection
