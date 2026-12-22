{{-- Every proof, what it asks and establishes, and what it came to. Not asked
     is never passed, and could not conclude is never failed: each proof says
     which it came to in its own words. --}}
<x-operator::heading>{{ __('plugins.proofs') }}</x-operator::heading>
@forelse ($proofs as $proof)
    <x-operator::a-proof :proof="$proof" />
@empty
    <x-operator::note>{{ __('plugins.no_proofs') }}</x-operator::note>
@endforelse
