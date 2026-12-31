{{-- What a start came to, or a switch of forms, which starts the new set the same
     way: said in one place, so neither leaves out what the other says. What it
     came to for each service it started for the first time comes first, but for a failure. --}}
@if ($came->failed)
    {{-- The failure ahead of everything else, with what the command wrote. --}}
    <x-design::notice tone="trouble">
        <x-design::strong>{{ __($came->cameToSaid) }}</x-design::strong>
        @forelse ($came->commandWrote as $line)
            <x-design::verbatim>{{ $line }}</x-design::verbatim>
        @empty
            {{-- The stack gave none of what the command wrote. --}}
        @endforelse
    </x-design::notice>
    <x-operator::what-the-proofs-came-to :proofs="$came->proofs" />
@else
    <x-operator::what-the-proofs-came-to :proofs="$came->proofs" />
    <x-design::body>{{ __($came->cameToSaid, ['why' => $came->because]) }}</x-design::body>
@endif
@if ($came->amountsToSaid !== '')
    {{-- Where the stack did not say what the services amount
         to, nothing is said in its place: what the verb did
         stands on its own. --}}
    <x-design::note>{{ __($came->amountsToSaid) }}</x-design::note>
@endif
<x-operator::the-steps-unsettled :steps="$came->unsettled" under />

<x-operator::what-did-not-stay-up :fell="$came->fell" />

@if ($came->namesWhatDidNotComeBack)
    {{-- Every service short of running, by name and with where it
         stood: a restart that brought back four of five is never
         a completed start, and the fifth is the one to go to. --}}
    @forelse ($came->notBack as $service)
        <x-design::note>{{ __('health.came_to.not_back', ['name' => $service->name, 'runs' => __($service->runsSaid)]) }}</x-design::note>
    @empty
        @if ($came->fell === [])
            <x-design::note>{{ __('health.came_to.none_named') }}</x-design::note>
        @endif
    @endforelse
@endif

@forelse ($came->leftOut as $left)
    {{-- Left out on purpose, with what it needed, so a service
         filtered by the configuration never reads as one that
         failed. --}}
    <x-design::note>{{ __($came->leftOutSaid, ['name' => $left->name, 'needs' => __($left->needsSaid)]) }}</x-design::note>
@empty
    {{-- Nothing left out is nothing to say about the verb. --}}
@endforelse

@forelse ($came->portsHeld as $held)
    {{-- The stack goes ahead where a port is shared, and names
         both sides so a service that cannot bind can be traced
         to what holds its port. --}}
    <x-design::note>{{ __('health.came_to.port_held', ['port' => $held->port, 'wanted_by' => $held->wantedBy, 'held_by' => $held->heldBy]) }}</x-design::note>
@empty
    {{-- No port it wanted was held, which is the ordinary case. --}}
@endforelse

@if ($came->commandSaid !== null)
    {{-- The exact command, at the foot where it does not lead:
         what somebody at a terminal checks the run against. A
         start the stack declined ran nothing, and has none. --}}
    <x-design::note>{{ __($came->commandSaid) }}</x-design::note>
    <x-design::verbatim>{{ $came->command }}</x-design::verbatim>
@endif
