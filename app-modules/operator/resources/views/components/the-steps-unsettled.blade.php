{{-- Each step after an act that did not come through, in the stack's words. It
     goes ahead of what an act that held came to, so that is never read as
     fully done, and under what any other came to, so a failure is said first.
     A screen names both places, and the steps are drawn in the one that is
     theirs. The way out is the stack's; none is offered here. --}}
@forelse ($here as $step)
    <x-design::notice>
        @if ($loop->first)
            <x-design::strong>{{ __($steps->heading) }}</x-design::strong>
            <x-design::body>{{ __($steps->means) }}</x-design::body>
        @endif
        <x-operator::emphasis>{{ $step->step }}</x-operator::emphasis>
        <x-design::body>{{ $step->why }}</x-design::body>
        <x-design::body>{{ __('stacks.refusal.remedy', ['remedy' => $step->remedy]) }}</x-design::body>
        @if ($step->detail !== '')
            <x-design::verbatim>{{ $step->detail }}</x-design::verbatim>
        @endif
    </x-design::notice>
@empty
    {{-- Every step after it came through, or they go in the other place. --}}
@endforelse
