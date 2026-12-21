{{-- Each grant an act ended or would end, named and never by its
     value, with what ending it leaves with the plugin. --}}
@forelse ($ended as $end)
    <x-operator::entry>
        <x-operator::emphasis>{{ __($end->carries->said->key, $end->carries->said->filling) }}</x-operator::emphasis>
        <x-design::body>{{ __('stacks.credentials.ended.was', ['plugin' => $end->plugin, 'fills' => $end->fills]) }}</x-design::body>
        <x-operator::what-an-end-leaves :leaves="$end->leaves" />
    </x-operator::entry>
@empty
    {{-- Drawn only where a grant ends. --}}
@endforelse
