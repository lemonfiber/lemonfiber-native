{{-- Each service a start brought up that did not stay up: how, what the stack
     says of its disk, and the last lines it wrote, as plain text. --}}
@forelse ($fell as $service)
    <x-design::notice tone="trouble">
        <x-design::strong>{{ __($service->said, ['name' => $service->name]) }}</x-design::strong>
        @if ($service->disk !== '')
            <x-design::body>{{ $service->disk }}</x-design::body>
        @endif
        @forelse ($service->wrote as $line)
            @if ($loop->first)
                <x-design::note>{{ __('health.fell.wrote') }}</x-design::note>
            @endif
            <x-design::verbatim>{{ $line }}</x-design::verbatim>
        @empty
            <x-design::note>{{ __('health.fell.wrote_nothing') }}</x-design::note>
        @endforelse
    </x-design::notice>
@empty
    {{-- Everything it brought up stayed up, which is the ordinary case. --}}
@endforelse
