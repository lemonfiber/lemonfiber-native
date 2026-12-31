@if ($getsIn->locked !== '')
    <x-design::notice>
        <x-design::strong>{{ $getsIn->locked }}</x-design::strong>
    </x-design::notice>
@endif
@if ($getsIn->elsewhere !== null)
    <x-design::body>{{ __($getsIn->elsewhere->key, $getsIn->elsewhere->filling) }}</x-design::body>
@endif
@if ($getsIn->said !== '')
    <x-design::body>{{ $getsIn->said }}</x-design::body>
@endif
@forelse ($getsIn->moments as $moment)
    <x-design::note>{{ __($moment->said, ['when' => trans_choice($moment->when->said, $moment->when->count)]) }}</x-design::note>
@empty
    {{-- Nothing: no moment of it is on record. --}}
@endforelse
