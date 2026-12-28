{{-- What somebody has to do or avoid because of a release, in the stack's own
     words and above everything else the release changed. --}}
@if ($notices !== [])
    <x-operator::emphasis>{{ __('updates.before_you_take_it') }}</x-operator::emphasis>
@endif
@forelse ($notices as $notice)
    <x-design::body>{{ $notice }}</x-design::body>
@empty
    {{-- It asks nothing of anybody, which is the ordinary case. --}}
@endforelse
