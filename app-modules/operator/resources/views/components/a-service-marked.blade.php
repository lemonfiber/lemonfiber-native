{{-- A service the stack marked because a proof owed it did not hold: still
     running, with the stack's reason, stopped again, or standing in a word
     this app has no word for; then each proof the
     mark names, or that they were held back from this sign-in, which says
     nothing of whether any held. --}}
@if ($mark->something !== '')
    <x-design::notice tone="attention">
        <x-design::strong>{{ $mark->name }}</x-design::strong>
        <x-design::body>{{ __($mark->something) }}</x-design::body>
    </x-design::notice>
@elseif ($mark->leftRunning)
    <x-design::notice tone="trouble">
        <x-design::strong>{{ __('health.marked.left_running', ['service' => $mark->name]) }}</x-design::strong>
        @if ($mark->because !== '')
            <x-design::body>{{ __('health.marked.not_stopped', ['why' => $mark->because]) }}</x-design::body>
        @endif
    </x-design::notice>
@else
    <x-design::notice tone="attention">
        <x-design::strong>{{ __('health.marked.stopped', ['service' => $mark->name]) }}</x-design::strong>
    </x-design::notice>
@endif
@if ($mark->heldBack)
    <x-design::body>{{ __('health.marked.held_back') }}</x-design::body>
@endif
@forelse ($mark->proofs as $proof)
    <x-operator::a-proof :proof="$proof" />
@empty
@endforelse
