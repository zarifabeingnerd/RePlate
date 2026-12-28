@extends('layouts.app')

@section('title', 'Rewards & badges')
@section('header', 'Rewards & badges')
@section('subheader', 'Earn points for every delivery and unlock badges as you go.')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-4"><x-stat label="Total points" :value="number_format($points)" icon="star" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Badges earned" :value="collect($progress)->whereNotNull('earned_at')->count().' / '.count($progress)" icon="award" /></div>
    </div>

    @if (empty($progress))
        <div class="card"><div class="card-body"><x-empty icon="award" title="No badges are available yet" /></div></div>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
            @foreach ($progress as $p)
                @php($badge = $p['badge'])
                @php($earned = $p['earned_at'] !== null)
                @php($unit = match ($badge->metric) { 'km' => ' km', 'deliveries' => ' deliveries', default => '' })
                <div class="col">
                    <div class="card h-100 {{ $earned ? 'border-success' : '' }}">
                        <div class="card-body">
                            <div class="d-flex gap-3 align-items-start mb-3">
                                <div class="stat-card"><div class="stat-icon {{ $earned ? '' : 'opacity-50' }}"><i class="bi bi-{{ $badge->icon ?: 'award' }}"></i></div></div>
                                <div>
                                    <h2 class="h6 mb-1">{{ $badge->name }}</h2>
                                    <div class="small text-muted">{{ $badge->description }}</div>
                                </div>
                            </div>
                            <div class="progress mb-1" role="progressbar" aria-label="{{ $badge->name }} progress" aria-valuenow="{{ $p['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar {{ $earned ? 'bg-success' : 'bg-primary' }}" style="width: {{ $p['percent'] }}%"></div>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span>{{ rtrim(rtrim(number_format($p['value'], 1), '0'), '.') }} / {{ $badge->threshold }}{{ $unit }}</span>
                                @if ($earned)
                                    <span class="text-success"><i class="bi bi-check-circle"></i> Earned {{ \Illuminate\Support\Carbon::parse($p['earned_at'])->format('M j, Y') }}</span>
                                @else
                                    <span class="text-muted">{{ $p['percent'] }}%</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
