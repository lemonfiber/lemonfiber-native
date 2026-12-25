{{-- A part in front of a service an act started: what became of it, the
     service it stands in front of, the adapter asked where the stack named
     one, and the stack's reason in its words. --}}
<x-operator::entry>
    <x-operator::emphasis>{{ __($part->said) }}</x-operator::emphasis>
    <x-design::body>{{ __('plugins.proved.in_front_of', ['service' => $part->service]) }}</x-design::body>
    @if ($part->adapter !== '')
        <x-operator::note>{{ __('plugins.proved.adapter', ['adapter' => $part->adapter]) }}</x-operator::note>
    @endif
    <x-operator::note>{{ $part->why }}</x-operator::note>
</x-operator::entry>
