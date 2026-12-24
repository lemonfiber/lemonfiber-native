{{-- What ending or giving one grant would do, labelled as nothing changed
     yet, or what it came to; the yes is offered on the reading alone, and not
     where the reading names the grant in a word this app has no word for. --}}
<x-design::notice>
    <x-design::strong>{{ __($change->wasDone ? $change->says->done : $change->says->reading) }}</x-design::strong>
</x-design::notice>
<x-design::body>{{ __($change->said->key, $change->said->filling) }}</x-design::body>
@if ($change->grant->carries->asks !== null)
    <x-design::note>{{ __($change->grant->carries->asks->key, $change->grant->carries->asks->filling) }}</x-design::note>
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
@if (! $change->wasDone && $change->grant->notOffered !== '')
    <x-operator::note>{{ __($change->grant->notOffered) }}</x-operator::note>
@elseif (! $change->wasDone)
    <x-operator::offered-action :label="__($change->says->agree)" tap="agree()" :offer="$offer" />
@endif
