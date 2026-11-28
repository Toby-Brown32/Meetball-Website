<div {{ $attributes->class('flex h-1 overflow-hidden rounded-full') }} aria-hidden="true">
    @foreach($teams as $team)
        <span class="flex-1 {{ $team->dotClasses() }}"></span>
    @endforeach
</div>
