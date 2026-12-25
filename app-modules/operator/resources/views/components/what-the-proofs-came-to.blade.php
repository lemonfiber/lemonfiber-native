{{-- What an act came to for the services it started for the first time,
     drawn before anything else the act came to: each service still running
     though it should have been stopped again, under the stack's reason; each
     part left running because who holds it could not be checked; each service
     stopped again, with what the act kept; each part that could not be
     claimed, never said to be stopped where it is still running; each claim
     asked, as a connection; the proofs that did not hold, why the proofs
     could not be asked, in the stack's words; and each proof that held,
     last. --}}
<x-operator::services-left-running :groups="$proofs->leftRunning" />
@forelse ($proofs->unchecked as $part)
    <x-operator::a-part-in-front :part="$part" />
@empty
@endforelse
@forelse ($proofs->stopped as $service)
    @if ($loop->first)
        <x-design::notice tone="attention">
            <x-design::strong>{{ __('plugins.proved.stopped') }}</x-design::strong>
            @if ($proofs->kept !== '')
                <x-design::body>{{ __($proofs->kept) }}</x-design::body>
            @endif
        </x-design::notice>
    @endif
    <x-design::body>{{ __('plugins.proved.stopped_service', ['service' => $service]) }}</x-design::body>
@empty
@endforelse
@forelse ($proofs->unclaimed as $part)
    <x-operator::a-part-in-front :part="$part" />
@empty
@endforelse
@forelse ($proofs->claimed as $connection)
    @if ($loop->first)
        <x-operator::heading>{{ __('plugins.proved.claimed') }}</x-operator::heading>
        <x-design::note>{{ __('plugins.proved.claimed_came_to') }}</x-design::note>
    @endif
    <x-operator::entry>
        <x-operator::a-connection :connection="$connection" />
    </x-operator::entry>
@empty
@endforelse
@if ($proofs->asksAnything())
    <x-operator::heading>{{ __('plugins.proved.heading') }}</x-operator::heading>
@endif
@forelse ($proofs->notHeld as $proof)
    <x-operator::a-proof :proof="$proof" />
@empty
@endforelse
@if ($proofs->unasked !== '')
    <x-design::notice tone="unknown">
        <x-design::body>{{ __('plugins.proved.unasked', ['why' => $proofs->unasked]) }}</x-design::body>
    </x-design::notice>
@endif
@forelse ($proofs->held as $proof)
    <x-operator::a-proof :proof="$proof" />
@empty
@endforelse
