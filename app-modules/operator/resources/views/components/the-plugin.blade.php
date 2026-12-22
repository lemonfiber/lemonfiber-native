{{-- A plugin, with what vouches for it. Reviewed or not is always said, and
     a word the stack did not record is left out rather than guessed. --}}
<x-design::card>
    <x-design::strong>{{ __('plugins.named', ['name' => $plugin->name, 'version' => $plugin->version]) }}</x-design::strong>
    @if ($plugin->reviewed)
        <x-design::body>{{ __('plugins.reviewed') }}</x-design::body>
    @else
        <x-design::body>{{ __('plugins.not_reviewed') }}</x-design::body>
    @endif
    @if ($plugin->source !== '')
        <x-operator::note>{{ __('plugins.from', ['source' => $plugin->source]) }}</x-operator::note>
    @endif
    @if ($plugin->standingSaid !== '')
        <x-operator::note>{{ __($plugin->standingSaid, ['why' => $plugin->standingWhy]) }}</x-operator::note>
    @endif
    @forelse ($plugin->outOfContract as $answer)
        @if ($loop->first)
            <x-design::strong>{{ __('plugins.out_of_contract') }}</x-design::strong>
        @endif
        <x-operator::note>{{ __('plugins.answered_out_of_contract', ['capability' => $answer->capability, 'operation' => $answer->operation, 'why' => $answer->why]) }}</x-operator::note>
    @empty
        {{-- Adapters that answered within their contracts are the plugin filling what it was chosen for, which the rest of the card already says. --}}
    @endforelse
    @if ($plugin->revision !== '')
        <x-operator::note>{{ __('plugins.revision', ['revision' => $plugin->revision]) }}</x-operator::note>
    @endif
    @if ($plugin->signed !== '')
        <x-operator::note>{{ __('plugins.signed', ['signed' => $plugin->signed]) }}</x-operator::note>
    @else
        <x-operator::note>{{ __('plugins.unsigned') }}</x-operator::note>
    @endif
    @unless ($plugin->owed === [])
        {{-- Each proof it owes, apart from every proof asked: owed is neither passed nor failed, and a plugin that owes one is never said to have had every proof hold. --}}
        <x-design::strong>{{ __('plugins.owed.heading') }}</x-design::strong>
        @forelse ($plugin->owed as $owed)
            @if ($owed->service === '')
                <x-design::body>{{ $owed->title }}</x-design::body>
            @else
                <x-design::body>{{ __('plugins.owed.proof_of', ['proof' => $owed->title, 'service' => $owed->service]) }}</x-design::body>
            @endif
        @empty
            {{-- Drawn only where it owes one. --}}
        @endforelse
        <x-operator::note>{{ __('plugins.owed.why') }}</x-operator::note>
    @endunless
    <x-design::strong>{{ __('plugins.images') }}</x-design::strong>
    @forelse ($plugin->images as $image)
        <x-design::body>{{ __('plugins.image', ['service' => $image->service, 'image' => $image->image, 'digest' => $image->digest]) }}</x-design::body>
        <x-operator::note>{{ __($image->said, ['because' => $image->because]) }}</x-operator::note>
    @empty
        <x-operator::note>{{ __('plugins.images_none') }}</x-operator::note>
    @endforelse
    @unless ($plugin->declined === [])
        {{-- A credential declined at install or update waits, unhanded, until it is granted. --}}
        <x-design::strong>{{ __('plugins.declined.heading') }}</x-design::strong>
        @forelse ($plugin->declined as $declined)
            <x-design::body>{{ __($declined->carries->said->key, $declined->carries->said->filling) }}</x-design::body>
            @if ($declined->carries->yours)
                <x-operator::note>{{ __('plugins.granting.for', ['fills' => $declined->fills]) }}</x-operator::note>
                <x-operator::note>{{ __('stacks.credentials.grants.why_yours', ['plugin' => $plugin->name]) }}</x-operator::note>
            @else
                <x-operator::note>{{ __('plugins.declined.for', ['fills' => $declined->fills]) }}</x-operator::note>
            @endif
            @if ($declined->carries->asks !== null)
                <x-operator::note>{{ __($declined->carries->asks->key, $declined->carries->asks->filling) }}</x-operator::note>
            @endif
        @empty
            {{-- Drawn only where one was declined. --}}
        @endforelse
        <x-operator::note>{{ __('plugins.declined.cure') }}</x-operator::note>
    @endunless
    @if ($plugin->upstream !== '')
        <x-operator::note>{{ __('plugins.upstream', ['upstream' => $plugin->upstream]) }}</x-operator::note>
    @endif
    @if ($plugin->licence !== '')
        <x-operator::note>{{ __('plugins.licence', ['licence' => $plugin->licence]) }}</x-operator::note>
    @endif
</x-design::card>
