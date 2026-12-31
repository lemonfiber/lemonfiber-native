@if (! $comingDown->found)
    <x-design::note>{{ __('health.coming.unknown') }}</x-design::note>
@elseif ($comingDown->offersWaiting())
    <x-operator::heading>{{ __('health.coming.heading') }}</x-operator::heading>
    @forelse ($comingDown->coming as $coming)
        <x-design::body>{{ __('health.coming.line', ['name' => $coming->name, 'progress' => $coming->progress, 'by' => __($coming->by)]) }}</x-design::body>
    @empty
        {{-- Nothing: only a client that did not say is named, below. --}}
    @endforelse
    @forelse ($comingDown->unsaid as $client)
        <x-design::body>{{ __($client->key, $client->filling) }}</x-design::body>
    @empty
        {{-- Nothing: every client said what it is downloading. --}}
    @endforelse
    <x-operator::what-going-ahead-interrupts :named="$comingDown->coming !== []" :untold="$comingDown->unsaid !== []" />
@endif
