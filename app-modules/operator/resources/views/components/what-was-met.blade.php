@if ($went->refused !== null)
    <x-operator::refused-in-its-words :refused="$went->refused" />
@elseif (! $went->isSignedIn)
    <x-operator::emphasis>{{ __('connection.session_has_ended') }}</x-operator::emphasis>
@else
    <x-operator::emphasis>{{ __($went->met, $went->filling()) }}</x-operator::emphasis>
    <x-design::body>{{ __($went->remedy, $went->filling()) }}</x-design::body>
@endif
