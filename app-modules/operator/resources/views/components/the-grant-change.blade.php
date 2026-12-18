{{-- What ending or giving one grant would do, labelled as nothing changed
     yet, or what it came to; the yes is offered on the reading alone. --}}
<x-design::notice>
    <x-design::strong>{{ __($change->wasDone ? $change->says->done : $change->says->reading) }}</x-design::strong>
</x-design::notice>
<x-design::body>{{ __('stacks.credentials.change.grant', ['credential' => $change->grant->credential, 'whose' => $change->grant->whose, 'plugin' => $change->grant->plugin, 'fills' => $change->grant->fills]) }}</x-design::body>
@if ($change->grant->asks !== '')
    <x-design::note>{{ __('stacks.credentials.grants.asks', ['asks' => $change->grant->asks]) }}</x-design::note>
@endif
@if ($change->restarts === '')
    <x-design::body>{{ __('stacks.credentials.change.restarts_nothing') }}</x-design::body>
@else
    <x-design::body>{{ __($change->says->restarts, ['services' => $change->restarts]) }}</x-design::body>
@endif
@if ($change->unrestarted !== '')
    <x-design::note>{{ __('stacks.credentials.change.unrestarted', ['why' => $change->unrestarted]) }}</x-design::note>
@endif
<x-design::note>{{ __($change->says->stays, ['plugin' => $change->grant->plugin, 'fills' => $change->grant->fills]) }}</x-design::note>
<x-operator::what-an-end-leaves :leaves="$change->leaves" />
@unless ($change->wasDone)
    <x-operator::offered-action :label="__($change->says->agree)" tap="agree()" :offer="$offer" />
@endunless
