@if ($reading && $services !== [])
    <x-operator::heading>{{ __('plugins.starts_again') }}</x-operator::heading>
    @forelse ($services as $service)
        <x-design::body>{{ $service }}</x-design::body>
    @empty
        {{-- Unreachable while the branch above guards it. --}}
    @endforelse
@endif
