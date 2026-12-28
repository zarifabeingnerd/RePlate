@props(['to', 'expired' => 'Expired'])
<span class="countdown" data-countdown="{{ $to->toIso8601String() }}" data-expired-text="{{ $expired }}" title="{{ $to->format('M j, Y g:i A') }}">{{ $to->diffForHumans() }}</span>
