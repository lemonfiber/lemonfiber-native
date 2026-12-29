{{-- Each scheduled run that goes on after a stop: it ends by itself, so it is a
     remark and no failure, with the command that ends it sooner. --}}
@forelse ($runs as $run)
    <x-operator::entry>
        @if ($loop->first)
            <x-design::heading>{{ __('health.still_going.heading') }}</x-design::heading>
            <x-operator::note>{{ __('health.still_going.means') }}</x-operator::note>
        @endif
        <x-design::body>{{ $run->service }}</x-design::body>
        <x-operator::note>{{ __('health.still_going.ended_with') }}</x-operator::note>
        <x-design::verbatim>{{ $run->endedWith }}</x-design::verbatim>
    </x-operator::entry>
@empty
    {{-- No scheduled run was busy, which is the ordinary case. --}}
@endforelse
