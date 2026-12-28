@extends('layouts.app')

@section('title', 'Announcements')
@section('header', 'Announcements')
@section('subheader', 'Send a notification to every active user, or to one role')

@section('content')
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header fw-semibold">Compose</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.announcements.store') }}" data-confirm="Send this announcement now? It cannot be unsent.">
                        @csrf
                        <x-field name="title" label="Title" required maxlength="150" />
                        <x-field name="body" type="textarea" label="Message" rows="6" required maxlength="3000" />
                        <x-select name="audience" label="Audience" :options="\App\Models\Announcement::AUDIENCES" value="all" required />
                        <button class="btn btn-primary"><i class="bi bi-send"></i> Send announcement</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header fw-semibold">History</div>
                @if ($announcements->isEmpty())
                    <div class="card-body"><x-empty icon="megaphone" title="No announcements sent yet" /></div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($announcements as $a)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="fw-semibold">{{ $a->title }}</span>
                                    <span class="badge pill-off text-nowrap">{{ \App\Models\Announcement::AUDIENCES[$a->audience] ?? $a->audience }}</span>
                                </div>
                                <p class="small mb-1" style="white-space: pre-line">{{ \Illuminate\Support\Str::limit($a->body, 300) }}</p>
                                <div class="small text-muted">
                                    {{ $a->author?->name ?? 'Unknown' }} ·
                                    @if ($a->sent_at)
                                        sent {{ $a->sent_at->format('M j, Y g:i A') }} to {{ number_format($a->recipients_count) }} user{{ $a->recipients_count == 1 ? '' : 's' }}
                                    @else
                                        not sent
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="mt-3">{{ $announcements->links() }}</div>
        </div>
    </div>
@endsection
