{{-- What stands after a start, or a switch of forms, that the operator has to know
     of: their own edits, what runs otherwise than it is written, the moves on
     offer, lemonfiber's guards, and what runs without the render devices. --}}
<x-operator::edits-kept :edits="$came->editsKept" />

<x-operator::what-a-verb-left :left="$came->left" />

<x-operator::moves-in-place :moves="$came->movesOnOffer" :after="__('updates.moves.an_update_takes_it')" />

<x-operator::guards-moved :guards="$came->guards" />

{{-- Each service written without the host's render devices, in the
     stack's words, and why the group owning them was not asked or kept. --}}
@forelse ($came->withoutRender as $service)
    <x-operator::entry>
        @if ($loop->first)
            <x-design::heading>{{ __('health.render.heading') }}</x-design::heading>
            @if ($came->whyNoRender !== '')
                <x-operator::note>{{ $came->whyNoRender }}</x-operator::note>
            @endif
        @endif
        <x-design::body>{{ $service }}</x-design::body>
    </x-operator::entry>
@empty
    {{-- Every service taking `render` has the devices, which is the ordinary case. --}}
@endforelse
