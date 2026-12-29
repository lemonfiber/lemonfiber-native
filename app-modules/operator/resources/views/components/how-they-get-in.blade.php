@if ($getsIn->locked !== '')
    <x-design::notice>
        <x-design::strong>{{ $getsIn->locked }}</x-design::strong>
    </x-design::notice>
@endif
@if ($getsIn->said !== '')
    <x-design::body>{{ $getsIn->said }}</x-design::body>
@endif
@foreach ($getsIn->moments as $moment)
    <x-design::note>{{ __($moment->said, ['when' => trans_choice($moment->when->said, $moment->when->count)]) }}</x-design::note>
@endforeach
