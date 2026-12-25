{{-- Every service an act could not stop again, under the stack's reason in
     its own words, each named on a line of its own and never counted. --}}
@forelse ($groups as $group)
    <x-design::notice tone="trouble">
        <x-design::strong>{{ __('plugins.proved.left_running') }}</x-design::strong>
        <x-design::body>{{ __('plugins.proved.not_stopped', ['why' => $group->because]) }}</x-design::body>
        @forelse ($group->services as $service)
            <x-design::body>{{ __('plugins.proved.still_running', ['service' => $service]) }}</x-design::body>
        @empty
            {{-- Unreachable: a reason is grouped only under a service the stack gave it for. --}}
        @endforelse
    </x-design::notice>
@empty
@endforelse
