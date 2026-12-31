@if ($named)
    <x-operator::note>{{ __('health.coming.interrupts') }}</x-operator::note>
@endif
@if ($untold)
    <x-operator::note>{{ __('health.coming.interrupts_untold') }}</x-operator::note>
@endif
