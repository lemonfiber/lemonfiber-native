{{-- One preset in the stack's words, in force or asked for, with what an hour of it costs and whether playing it costs this machine. --}}
<x-design::card>
    <x-design::strong>{{ $preset->preset }}</x-design::strong>
    <x-design::note>{{ __('quality.for', ['scope' => $preset->scope]) }}</x-design::note>
    <x-design::body>{{ $preset->means }}</x-design::body>
    <x-design::body>{{ $preset->resolution }}</x-design::body>
    <x-design::body>{{ __('quality.per_hour', ['size' => $preset->sizePerHour]) }}</x-design::body>
    <x-design::note>{{ $preset->transcoding }}</x-design::note>
    {{-- A property of this machine, not of the preset. --}}
    @if ($preset->transcodesHere)
        <x-design::strong>{{ __('quality.transcodes_here') }}</x-design::strong>
    @endif
</x-design::card>
