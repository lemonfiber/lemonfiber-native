@if ($none || $names !== [])
    <x-design::notice>
        <x-design::strong>{{ __($none ? 'stacks.copy.not_copied.none' : 'stacks.copy.not_copied.some') }}</x-design::strong>
        <x-design::body>{{ __($names === [] ? 'stacks.copy.not_copied.no_file' : 'stacks.copy.not_copied.no_file_for') }}</x-design::body>
        @forelse ($names as $name)
            <x-design::body>{{ $name }}</x-design::body>
        @empty
            {{-- The stack named no part of it. --}}
        @endforelse
    </x-design::notice>
@endif
