<span {{ $attributes->merge(['class' => $classes]) }}>@if($showLabel){{ $slot->isEmpty() ? $label : $slot }}@endif</span>
