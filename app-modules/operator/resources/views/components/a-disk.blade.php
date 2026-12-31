{{-- One disk: what it holds, where it is mounted, where it stands and its figures, dated where they are not live. --}}
<x-design::card>
    <x-design::strong>{{ __($disk->holdsSaid) }}</x-design::strong>

    @if ($disk->point !== '')
        <x-design::verbatim>{{ $disk->point }}</x-design::verbatim>
    @endif

    <x-design::body>{{ __($disk->standsSaid) }}</x-design::body>

    @if ($disk->free !== null)
        <x-design::note>{{ __('stacks.room.free', ['size' => __($disk->free->said, $disk->free->filling)]) }}</x-design::note>
    @else
        <x-design::note>{{ __('stacks.room.free_unread') }}</x-design::note>
    @endif

    @if ($disk->limit !== null)
        <x-design::note>{{ __('stacks.room.limit', ['size' => __($disk->limit->said, $disk->limit->filling)]) }}</x-design::note>
    @endif

    <x-design::note>{{ __('stacks.room.committed', ['size' => __($disk->committed->said, $disk->committed->filling)]) }}</x-design::note>

    @if ($disk->projected !== null)
        <x-design::note>{{ __('stacks.room.projected', ['size' => __($disk->projected->said, $disk->projected->filling)]) }}</x-design::note>
    @endif

    {{-- A network share answers with what it was last told, so its
         figures are dated rather than presented as now. --}}
    @if ($disk->agoSaid !== '')
        <x-design::note>{{ __('stacks.room.as_of', ['ago' => trans_choice($disk->agoSaid, $disk->agoCount)]) }}</x-design::note>
    @endif
    @if ($disk->readSaid !== '')
        <x-design::note>{{ __($disk->readSaid) }}</x-design::note>
    @endif
</x-design::card>
