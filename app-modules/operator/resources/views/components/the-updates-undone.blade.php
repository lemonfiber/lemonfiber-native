{{-- Each update of a plugin that is undone, or would be: the versions it goes
     between, and of each service whether its data goes back and to when, what
     it stored since, and whether the household's accounts go with it. --}}
@forelse ($updates as $update)
    <x-operator::entry>
        <x-operator::emphasis>{{ __($update->said, ['plugin' => $update->plugin, 'from' => $update->from, 'to' => $update->to]) }}</x-operator::emphasis>

        @forelse ($update->services as $service)
            <x-design::body>{{ __($service->said, ['service' => $service->service, 'ago' => trans_choice($service->backTo->said, $service->backTo->count)]) }}</x-design::body>
            @if ($service->setAsideSaid !== '')
                <x-operator::note>{{ __($service->setAsideSaid) }}</x-operator::note>
            @endif
            @if ($service->accountsSaid !== '')
                <x-operator::note>{{ __($service->accountsSaid) }}</x-operator::note>
            @endif
        @empty
            {{-- The version it goes back to has no service of its own. --}}
        @endforelse
    </x-operator::entry>
@empty
    {{-- It undoes no update of a plugin, which is the ordinary case. --}}
@endforelse
