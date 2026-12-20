{{-- A service the stack holds back, and everything it waits for, never by value,
     each setting with what it is for where the stack says. --}}
<x-design::strong>{{ __('plugins.waiting.held_back', ['service' => $waiting->service]) }}</x-design::strong>
@forelse ($waiting->wants as $want)
    <x-design::note>{{ __($want->said->key, $want->said->filling) }}</x-design::note>
    @unless ($want->description === '')
        <x-design::note>{{ $want->description }}</x-design::note>
    @endunless
@empty
    <x-design::note>{{ __('plugins.waiting.nothing_said') }}</x-design::note>
@endforelse
