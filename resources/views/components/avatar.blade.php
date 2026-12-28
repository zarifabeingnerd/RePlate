@props(['user', 'large' => false])
<span {{ $attributes->merge(['class' => 'avatar'.($large ? ' avatar-lg' : '')]) }} aria-hidden="true">{{ mb_strtoupper(mb_substr($user->displayName(), 0, 1)) }}</span>
