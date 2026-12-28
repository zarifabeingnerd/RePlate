@extends('layouts.app')

@php
    use App\Enums\UserRole;
    use App\Enums\UserStatus;
    use App\Models\VerificationRequest;
    $isSelf = auth()->id() === $user->id;
    $canModerate = ! $user->isAdmin();
@endphp

@section('title', $user->displayName())
@section('back', route('admin.users.index'))
@section('header', ($user->isAdmin() ? 'Administrator' : 'User').' profile: '.$user->displayName())
@section('subheader', $user->role->label().' · joined '.$user->created_at->format('M j, Y'))
@section('headtools')
    @if ($canModerate)
        @if (in_array($user->status, [UserStatus::Pending, UserStatus::Rejected], true))
            <a class="btn btn-primary" href="{{ route('admin.users.review', $user) }}">Review application</a>
        @elseif ($user->status === UserStatus::Active)
            <a class="btn btn-outline-danger" href="{{ route('admin.users.suspend.form', $user) }}"><i class="bi bi-slash-circle"></i> Suspend</a>
        @elseif ($user->status === UserStatus::Suspended)
            <form method="POST" action="{{ route('admin.users.reinstate', $user) }}" data-confirm="Reinstate this account?">@csrf<button class="btn btn-primary"><i class="bi bi-arrow-counterclockwise"></i> Reinstate</button></form>
        @endif
        @if ($user->isDonor())<a class="btn btn-outline-secondary" href="{{ route('admin.csr.index', ['donor' => $user->id]) }}">CSR report</a>@endif
    @endif
@endsection

@section('content')
    <div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-3">
        <x-avatar :user="$user" large />
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2"><h2 class="h5 mb-0">{{ $user->displayName() }}</h2><span class="badge pill-info">{{ $user->role->label() }}</span><x-status :status="$user->status" /></div>
            <div class="small text-muted text-break">{{ $user->email }}@if ($user->phone) · {{ $user->phone }}@endif</div>
        </div>
    </div></div>
    @if ($user->status_reason)
        <div class="alert alert-secondary"><strong>Status reason:</strong> {{ $user->status_reason }}</div>
    @endif

    @if ($impact)
        <div class="card mb-3"><div class="card-body">
            <h2 class="h6 mb-3">Activity to date</h2>
            <div class="tiles">
                @foreach (match (true) {
                    $user->isDonor() => ['Donations completed' => number_format($impact['donations']), 'Meals saved' => number_format($impact['meals']), 'Food rescued' => number_format($impact['kg'], 1).' kg'],
                    $user->isRecipient() => ['Handovers received' => number_format($impact['donations']), 'Meals received' => number_format($impact['meals']), 'Open allocations' => number_format($impact['open_allocations'])],
                    default => ['Deliveries completed' => number_format($impact['deliveries']), 'Distance' => number_format($impact['km'], 1).' km', 'Meals delivered' => number_format($impact['meals'])],
                } as $label => $value)<div><span>{{ $label }}</span><strong>{{ $value }}</strong></div>@endforeach
            </div>
        </div></div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold">Contact</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5">Name</dt><dd class="col-7">{{ $user->name }}</dd>
                        <dt class="col-5">Email</dt><dd class="col-7 text-break"><a href="mailto:{{ $user->email }}">{{ $user->email }}</a>
                            @if ($user->email_verified_at)<i class="bi bi-patch-check-fill text-success" title="Verified"></i>@endif</dd>
                        <dt class="col-5">Phone</dt><dd class="col-7">{{ $user->phone ?? '—' }}</dd>
                        <dt class="col-5">Address</dt><dd class="col-7">{{ $user->address ?? '—' }}</dd>
                        <dt class="col-5">Approved</dt><dd class="col-7">{{ $user->approved_at?->format('M j, Y') ?? '—' }}</dd>
                        <dt class="col-5">Rating</dt><dd class="col-7">@if ($rating !== null)<i class="bi bi-star-fill text-warning"></i> {{ $rating }} / 5 @else — @endif</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold">Organization</div>
                <div class="card-body">
                    @if ($org = $user->organization)
                        <dl class="row mb-0 small">
                            <dt class="col-5">Name</dt><dd class="col-7">{{ $org->name }}</dd>
                            <dt class="col-5">Type</dt><dd class="col-7">{{ $org->type?->label() ?? '—' }}</dd>
                            <dt class="col-5">Registration no.</dt><dd class="col-7">{{ $org->registration_number ?? '—' }}</dd>
                            <dt class="col-5">Phone</dt><dd class="col-7">{{ $org->phone ?? '—' }}</dd>
                            <dt class="col-5">Address</dt><dd class="col-7">{{ $org->address ?? '—' }}</dd>
                            <dt class="col-5">Verified</dt><dd class="col-7">@if ($org->verified_at)<span class="text-success"><i class="bi bi-patch-check-fill"></i> {{ $org->verified_at->format('M j, Y') }}</span>@else Not verified @endif</dd>
                        </dl>
                        @if ($org->description)<p class="small text-muted mt-2 mb-0">{{ $org->description }}</p>@endif
                    @else
                        <p class="text-muted small mb-0">Not registered as an organization.</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold">{{ $user->role->label() }} profile</div>
                <div class="card-body">
                    @if ($user->isDonor() && $user->donorProfile)
                        <dl class="row mb-0 small">
                            <dt class="col-5">Donor type</dt><dd class="col-7">{{ $user->donorProfile->donor_type?->label() ?? '—' }}</dd>
                        </dl>
                    @elseif ($user->isRecipient() && ($p = $user->recipientProfile))
                        <dl class="row mb-0 small">
                            <dt class="col-6">Recipient type</dt><dd class="col-6">{{ $p->recipient_type?->label() ?? '—' }}</dd>
                            <dt class="col-6">Daily capacity</dt><dd class="col-6">{{ $p->daily_capacity }}</dd>
                            <dt class="col-6">People served</dt><dd class="col-6">{{ $p->people_served }}</dd>
                            <dt class="col-6">Priority level</dt><dd class="col-6">{{ $p->priority_level }} / 5</dd>
                            <dt class="col-6">Can self-pickup</dt><dd class="col-6">{{ $p->can_self_pickup ? 'Yes' : 'No' }}</dd>
                        </dl>
                        <form method="POST" action="{{ route('admin.users.priority', $user) }}" class="d-flex gap-2 mt-3">
                            @csrf
                            <select name="priority_level" class="form-select form-select-sm" aria-label="Priority level">
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" @selected((int) $p->priority_level === $i)>Priority {{ $i }}</option>
                                @endfor
                            </select>
                            <button class="btn btn-sm btn-outline-primary text-nowrap">Set priority</button>
                        </form>
                    @elseif ($user->isRider() && ($p = $user->riderProfile))
                        <dl class="row mb-0 small">
                            <dt class="col-6">Vehicle</dt><dd class="col-6">{{ \App\Models\RiderProfile::VEHICLES[$p->vehicle_type] ?? $p->vehicle_type }}</dd>
                            <dt class="col-6">Service radius</dt><dd class="col-6">{{ $p->service_radius_km }} km</dd>
                            <dt class="col-6">Points</dt><dd class="col-6">{{ number_format($p->points) }}</dd>
                            <dt class="col-6">Available now</dt><dd class="col-6">{{ $p->is_available ? 'Yes' : 'No' }}</dd>
                            <dt class="col-6">Last location</dt><dd class="col-6">{{ $p->location_updated_at?->diffForHumans() ?? '—' }}</dd>
                        </dl>
                    @else
                        <p class="text-muted small mb-0">No role profile.</p>
                    @endif

                    @unless ($isSelf)
                        <hr>
                        <form method="POST" action="{{ route('admin.users.role', $user) }}" class="d-flex gap-2" data-confirm="Change this user's role?">
                            @csrf
                            <select name="role" class="form-select form-select-sm" aria-label="Role">
                                @foreach (UserRole::options() as $v => $l)
                                    <option value="{{ $v }}" @selected($user->role->value === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-secondary text-nowrap">Change role</button>
                        </form>
                    @endunless
                </div>
            </div>
        </div>
    </div>

    @if ($user->badges->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header fw-semibold">Badges</div>
            <div class="card-body d-flex flex-wrap gap-2">
                @foreach ($user->badges as $b)
                    <span class="badge pill-off" title="{{ $b->description }}">
                        <i class="bi bi-{{ $b->icon ?: 'award' }}"></i> {{ $b->name }}
                        @if ($b->pivot->awarded_at)<span class="text-muted">· {{ \Illuminate\Support\Carbon::parse($b->pivot->awarded_at)->format('M j, Y') }}</span>@endif
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-header fw-semibold">Verification documents</div>
        @if ($user->verificationRequests->isEmpty())
            <div class="card-body"><x-empty icon="file-earmark" title="No documents submitted" /></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Document</th><th>Number</th><th>Submitted</th><th>Status</th><th>Reviewer</th><th>Notes</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($user->verificationRequests->sortByDesc('id') as $v)
                            <tr>
                                <td>{{ VerificationRequest::DOCUMENT_TYPES[$v->document_type] ?? $v->document_type }}</td>
                                <td>{{ $v->document_number ?? '—' }}</td>
                                <td class="small text-nowrap">{{ $v->created_at->format('M j, Y') }}</td>
                                <td><x-status :status="$v->status" /></td>
                                <td class="small">{{ $v->reviewer?->name ?? '—' }}@if ($v->reviewed_at)<div class="text-muted">{{ $v->reviewed_at->format('M j, Y') }}</div>@endif</td>
                                <td class="small">{{ $v->review_notes ?? '—' }}</td>
                                <td class="text-end"><a href="{{ route('admin.verifications.document', $v) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-box-arrow-up-right"></i> View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="row g-3">
        @if ($user->isDonor() || $listings->isNotEmpty())
            <div class="col-12">
                <div class="card h-100">
                    <div class="card-header fw-semibold">Recent listings</div>
                    @if ($listings->isEmpty())
                        <div class="card-body"><x-empty icon="basket" title="No listings yet" /></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light"><tr><th>Title</th><th>Qty</th><th>Status</th><th>Created</th></tr></thead>
                                <tbody>
                                    @foreach ($listings as $l)
                                        <tr>
                                            <td><a href="{{ route('admin.listings.show', $l) }}">{{ $l->title }}</a></td>
                                            <td class="small">{{ $l->quantity_remaining }} / {{ $l->quantity }} {{ $l->unit->value }}</td>
                                            <td><x-status :status="$l->status" /></td>
                                            <td class="small text-nowrap">{{ $l->created_at->format('M j, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        @if ($user->isRecipient() || $allocations->isNotEmpty())
            <div class="col-12">
                <div class="card h-100">
                    <div class="card-header fw-semibold">Recent allocations received</div>
                    @if ($allocations->isEmpty())
                        <div class="card-body"><x-empty icon="bag-check" title="No allocations yet" /></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light"><tr><th>Listing</th><th>Qty</th><th>Method</th><th>Status</th><th>Created</th></tr></thead>
                                <tbody>
                                    @foreach ($allocations as $a)
                                        <tr>
                                            <td><a href="{{ route('allocations.show', $a) }}">{{ $a->listing?->title ?? 'Listing #'.$a->food_listing_id }}</a></td>
                                            <td class="small">{{ $a->quantity }}</td>
                                            <td class="small">{{ $a->fulfillment_method->label() }}</td>
                                            <td><x-status :status="$a->status" /></td>
                                            <td class="small text-nowrap">{{ $a->created_at->format('M j, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        @if ($user->isRider() || $tasks->isNotEmpty())
            <div class="col-12">
                <div class="card h-100">
                    <div class="card-header fw-semibold">Recent deliveries</div>
                    @if ($tasks->isEmpty())
                        <div class="card-body"><x-empty icon="bicycle" title="No deliveries yet" /></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light"><tr><th>Listing</th><th>Distance</th><th>Status</th><th>Created</th></tr></thead>
                                <tbody>
                                    @foreach ($tasks as $t)
                                        <tr>
                                            <td><a href="{{ route('allocations.show', $t->allocation) }}">{{ $t->allocation->listing?->title ?? 'Allocation #'.$t->allocation_id }}</a></td>
                                            <td class="small">{{ $t->distance_km !== null ? number_format($t->distance_km, 1).' km' : '—' }}</td>
                                            <td><x-status :status="$t->status" /></td>
                                            <td class="small text-nowrap">{{ $t->created_at->format('M j, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection
