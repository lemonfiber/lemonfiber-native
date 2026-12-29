{{-- What a verb left running: what the household misses, each scheduled run
     that ends by itself, each service outside its fence, and each container of a
     service the stack no longer has, with the command that removes it. --}}
@if ($left->unwatched !== '')
    <x-design::notice>
        <x-design::body>{{ $left->unwatched }}</x-design::body>
    </x-design::notice>
@endif

<x-operator::the-runs-still-going :runs="$left->stillGoing" />

@forelse ($left->outsideFence as $service)
    <x-operator::entry>
        @if ($loop->first)
            <x-design::heading>{{ __('health.left.outside_fence') }}</x-design::heading>
            <x-operator::note>{{ __('health.left.outside_fence_means') }}</x-operator::note>
        @endif
        <x-design::body>{{ $service }}</x-design::body>
    </x-operator::entry>
@empty
    {{-- Every service with a fence runs inside it, which is the ordinary case. --}}
@endforelse

@forelse ($left->leftOver as $container)
    <x-operator::entry>
        @if ($loop->first)
            <x-design::heading>{{ __('health.left.over') }}</x-design::heading>
            <x-operator::note>{{ __('health.left.over_means') }}</x-operator::note>
        @endif
        <x-design::body>{{ $container->service }}</x-design::body>
        @if ($container->lostItsNetwork)
            <x-operator::note>{{ __('health.left.cut_off', ['service' => $container->service]) }}</x-operator::note>
        @endif
        <x-operator::note>{{ __('health.left.removed_with') }}</x-operator::note>
        <x-design::verbatim>{{ $container->removedWith }}</x-design::verbatim>
    </x-operator::entry>
@empty
    {{-- Every container belongs to a service of the stack, which is the ordinary case. --}}
@endforelse
