@if ($waits)
    <x-design::the-next-frame />
@elseif ($comingDown !== null)
    <x-operator::what-a-stop-interrupts :coming-down="$comingDown" />
@endif
