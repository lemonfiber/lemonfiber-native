{{-- That the act beside it is not working right now, in the core's words as
     they were written, and what to do about it where the core says. --}}
@if ($now->isSaid())
<x-design::notice tone="attention">
    <x-design::strong>{{ $now->said }}</x-design::strong>
    @if ($now->remedy !== '')
        <x-design::body>{{ $now->remedy }}</x-design::body>
    @endif
</x-design::notice>
@endif
