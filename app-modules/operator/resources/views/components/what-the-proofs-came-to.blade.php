{{-- What the proofs owed the services an act started came to, drawn before
     anything else the act came to: each service still running though a proof
     did not hold, under the stack's reason and named one by one; each service
     stopped again, beside the proofs that did not hold; why the proofs could
     not be asked, in the stack's words; and each proof that held, last. --}}
@forelse ($proofs->leftRunning as $group)
    <x-design::notice tone="trouble">
        <x-design::strong>{{ __('plugins.proved.left_running') }}</x-design::strong>
        <x-design::body>{{ __('plugins.proved.not_stopped', ['why' => $group->because]) }}</x-design::body>
        @forelse ($group->services as $service)
            <x-design::body>{{ __('plugins.proved.still_running', ['service' => $service]) }}</x-design::body>
        @empty
            {{-- Unreachable: a reason is grouped only under a service the stack gave it for. --}}
        @endforelse
    </x-design::notice>
@empty
@endforelse
@forelse ($proofs->stopped as $service)
    @if ($loop->first)
        <x-design::notice tone="attention">
            <x-design::strong>{{ __('plugins.proved.stopped') }}</x-design::strong>
            <x-design::body>{{ __('plugins.proved.value_kept') }}</x-design::body>
        </x-design::notice>
    @endif
    <x-design::body>{{ __('plugins.proved.stopped_service', ['service' => $service]) }}</x-design::body>
@empty
@endforelse
@if ($proofs->saysAnything())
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
