{{-- Moves in place and plugin updates, one a row, each kind under its own
     heading: the plugin and the service whose place it takes, or the version
     an update replaces, with why where one was not taken. --}}
@forelse ($moves as $move)
    <x-operator::entry>
        @if ($move->heading !== '')
            <x-design::heading>{{ __($move->heading) }}</x-design::heading>
        @endif

        <x-design::body>{{ __($move->said, ['plugin' => $move->plugin, 'service' => $move->service, 'from' => $move->from]) }}</x-design::body>

        @if ($move->cameWith !== '')
            <x-operator::note>{{ __('updates.plugins.came_with', ['release' => $move->cameWith]) }}</x-operator::note>
        @endif

        @if ($move->withdrawnBecause !== '')
            <x-operator::note>{{ __('updates.plugins.withdrawn') }}</x-operator::note>
            <x-operator::note>{{ $move->withdrawnBecause }}</x-operator::note>
        @endif

        @forelse ($move->steps as $step)
            <x-operator::note>{{ __('updates.plugins.step', ['service' => $step->service, 'from' => $step->from, 'to' => $step->to]) }}</x-operator::note>
            @if ($step->refusal !== '')
                <x-operator::note>{{ __('updates.plugins.refused', ['service' => $step->service]) }}</x-operator::note>
                <x-operator::note>{{ $step->refusal }}</x-operator::note>
            @endif
        @empty
            {{-- It moves no service to another version, or the stack did not read which. --}}
        @endforelse

        @if ($move->stopsOnceMore !== [])
            <x-operator::note>{{ __('updates.stops.once_more', ['services' => implode(', ', $move->stopsOnceMore)]) }}</x-operator::note>
        @endif

        @if ($move->owesAReason && $move->because !== '')
            <x-operator::note>{{ $move->because }}</x-operator::note>
        @elseif ($move->owesAReason)
            <x-operator::note>{{ __('updates.moves.why_unsaid') }}</x-operator::note>
        @endif

        @if ($loop->last && $after !== null)
            <x-operator::note>{{ $after }}</x-operator::note>
        @endif
    </x-operator::entry>
@empty
@endforelse
