{{-- One proof, what it asks and establishes, of which service where the stack
     said, and what it came to. Not asked is never passed, and could not
     conclude is never failed: it says which in its own words. --}}
<x-operator::entry>
    <x-operator::emphasis>{{ $proof->establishes }}</x-operator::emphasis>
    @if ($proof->of !== '')
        <x-operator::note>{{ __('plugins.proof_asked_of', ['service' => $proof->of]) }}</x-operator::note>
    @endif
    @if ($proof->asks !== '')
        <x-operator::note>{{ $proof->asks }}</x-operator::note>
    @endif
    @if ($proof->why !== '')
        <x-design::body>{{ $proof->why }}</x-design::body>
    @endif
    <x-design::body>{{ __($proof->cameToSaid) }}</x-design::body>
    @forelse ($proof->said as $said)
        <x-operator::note>{{ $said }}</x-operator::note>
    @empty
        {{-- Nothing said with it, which is a proof not asked or one that held. --}}
    @endforelse
</x-operator::entry>
