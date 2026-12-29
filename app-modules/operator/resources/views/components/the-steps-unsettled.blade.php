{{-- Each step after an act that did not come through, in the stack's words and
     ahead of what the act came to, so an act that held is never read as fully
     done. The way out is the stack's; none is offered here. --}}
@forelse ($steps as $step)
    <x-design::notice>
        @if ($loop->first)
            <x-design::strong>{{ __('health.unsettled.heading') }}</x-design::strong>
            <x-design::body>{{ __('health.unsettled.means') }}</x-design::body>
        @endif
        <x-operator::emphasis>{{ $step->step }}</x-operator::emphasis>
        <x-design::body>{{ $step->why }}</x-design::body>
        <x-design::body>{{ __('stacks.refusal.remedy', ['remedy' => $step->remedy]) }}</x-design::body>
        @if ($step->detail !== '')
            <x-design::verbatim>{{ $step->detail }}</x-design::verbatim>
        @endif
    </x-design::notice>
@empty
    {{-- Every step after it came through, which is the ordinary case. --}}
@endforelse
