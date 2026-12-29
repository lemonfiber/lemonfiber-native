{{-- Whether a command does its work on time, as the stack tells it, when it last
     did, and why its last try came to nothing. --}}
@if ($wakes->isLate)
    <x-design::notice tone="trouble">
        <x-design::strong>{{ __($wakes->said) }}</x-design::strong>
    </x-design::notice>
@else
    <x-design::body>{{ __($wakes->said) }}</x-design::body>
@endif
<x-design::note>{{ __($wakes->lastSaid, ['ago' => trans_choice($wakes->last->said, $wakes->last->count)]) }}</x-design::note>
@if ($wakes->missedWhy !== '')
    <x-design::note>{{ __('stacks.wakes.missed', ['ago' => trans_choice($wakes->missed->said, $wakes->missed->count), 'why' => $wakes->missedWhy]) }}</x-design::note>
@endif
