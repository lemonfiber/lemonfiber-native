@use('Modules\Operator\Internal\AGlossedWord')
@use('Modules\Kernel\Api\SearchingForCrossSeeds')
<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :words="$this->wordsOnThisScreen(AGlossedWord::Indexer, AGlossedWord::Indexers, AGlossedWord::Seeding, AGlossedWord::Torrent, AGlossedWord::Tracker)" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
    <x-design::title>{{ __('cross_seeding.title') }}</x-design::title>
    <x-design::notice :tone="$this->answer()->tone">
        <x-design::strong>{{ __($this->answer()->stateSaid) }}</x-design::strong>
        <x-design::body>{{ __('cross_seeding.tool', ['tool' => $this->answer()->tool]) }}</x-design::body>
    </x-design::notice>
    @if ($this->answer()->proof !== null)
        <x-operator::its-proof :proof="$this->answer()->proof" />
    @endif

    @if ($this->answer()->client->something !== '')
        <x-design::body>{{ __($this->answer()->client->something) }}</x-design::body>
    @elseif ($this->answer()->client->taken)
        <x-design::body>{{ __('cross_seeding.client.taken') }}</x-design::body>
    @else
        <x-design::notice tone="trouble">
            <x-design::strong>{{ __('cross_seeding.client.halted') }}</x-design::strong>
            <x-operator::emphasis>{{ $this->answer()->client->why }}</x-operator::emphasis>
        </x-design::notice>
    @endif

    @if ($this->howTheWorkGoes()->stands->went->cameBack())
        @if ($this->howTheWorkGoes()->stands->isWorking())
            <x-design::standing :said="__('cross_seeding.now.running')" tone="working" />
            <x-operator::following-a-job :said="$this->whatItSays()" />
        @elseif ($this->howTheWorkGoes()->stands->hasEnded())
            <x-operator::why-it-ended :stands="$this->howTheWorkGoes()->stands" />
            <x-design::notice tone="unknown">
                <x-design::strong>{{ __('cross_seeding.now.no_outcome') }}</x-design::strong>
            </x-design::notice>
        @elseif ($this->howTheWorkGoes()->refused !== null)
            <x-design::notice>
                <x-design::strong>{{ __('cross_seeding.now.refused') }}</x-design::strong>
                <x-operator::refused-in-its-words :refused="$this->howTheWorkGoes()->refused" />
            </x-design::notice>
        @endif
    @else
        <x-operator::what-stood-in-the-way
            :settings-would-not-open="$this->theSettingsWouldNotOpen"
            :went="$this->howTheWorkGoes()->stands->went"
            ask-again=""
            :goes="$this->goes()"
        />
    @endif
    @if ($this->answer()->searched->said !== '')
        <x-design::notice tone="quiet">
            <x-design::strong>{{ __($this->answer()->searched->said) }}</x-design::strong>
            @if ($this->answer()->searched->why !== '')
                <x-operator::emphasis>{{ $this->answer()->searched->why }}</x-operator::emphasis>
            @endif
        </x-design::notice>
    @endif

    <x-design::section :label="__('cross_seeding.pass.title')">
        @if ($this->answer()->pass->ran)
            <x-design::body>{{ __($this->answer()->pass->dryRun ? 'cross_seeding.pass.dry_run' : 'cross_seeding.pass.adding') }}</x-design::body>
            <x-design::body>{{ __('cross_seeding.pass.started', ['ago' => trans_choice($this->answer()->pass->started->said, $this->answer()->pass->started->count)]) }}</x-design::body>
            @if ($this->answer()->pass->running)
                <x-design::body>{{ __('cross_seeding.pass.running') }}</x-design::body>
            @else
                <x-design::body>{{ __('cross_seeding.pass.ended', ['ago' => trans_choice($this->answer()->pass->ended->said, $this->answer()->pass->ended->count)]) }}</x-design::body>
            @endif
            @forelse ($this->answer()->pass->indexers as $indexer)
                @if ($indexer->failed)
                    <x-design::notice tone="trouble">
                        <x-design::strong>{{ __('cross_seeding.pass.indexer_failed', ['indexer' => $indexer->name]) }}</x-design::strong>
                        <x-operator::emphasis>{{ $indexer->why }}</x-operator::emphasis>
                    </x-design::notice>
                @else
                    <x-design::row :headline="$indexer->name" :supporting="__($indexer->said)" />
                @endif
            @empty
                {{-- Nothing: a pass that asked no indexer has none to name. --}}
            @endforelse
        @else
            <x-design::body>{{ __('cross_seeding.pass.none') }}</x-design::body>
        @endif
    </x-design::section>

    @forelse ($this->answer()->groups as $group)
        <x-design::section :label="__($group->said, ['count' => $group->count])">
            @forelse ($group->matches as $match)
                <x-design::row :headline="$match->item" :supporting="__('cross_seeding.match.on', ['tracker' => $match->tracker, 'detail' => __($match->said, $match->with)])" />
            @empty
                {{-- Nothing: a decision nothing came to is not drawn. --}}
            @endforelse
        </x-design::section>
    @empty
        <x-design::row :headline="__('cross_seeding.match.none')" />
    @endforelse

    <x-design::section :label="__('cross_seeding.indexers')">
        @forelse ($this->answer()->indexers as $indexer)
            @if ($indexer->something !== '')
                <x-design::row :headline="$indexer->name" :supporting="__($indexer->something)" />
            @elseif ($indexer->taken)
                <x-design::row :headline="$indexer->name" :supporting="__('cross_seeding.credential.taken')" />
            @else
                <x-design::notice tone="trouble">
                    <x-design::strong>{{ __('cross_seeding.credential.refused', ['name' => $indexer->name]) }}</x-design::strong>
                    <x-operator::emphasis>{{ $indexer->why }}</x-operator::emphasis>
                </x-design::notice>
            @endif
        @empty
            <x-design::row :headline="__('cross_seeding.no_indexers')" />
        @endforelse
    </x-design::section>

    @unless ($this->howTheWorkGoes()->stands->isWorking())
        <x-design::note>{{ __('cross_seeding.now.searching_has_no_bound') }}</x-design::note>
        <x-operator::offered-action :label="__('cross_seeding.now.look')" tap="look()" tone="tonal" :offer="$this->offered(SearchingForCrossSeeds::Search)" />
        @if ($this->maySeed())
            <x-design::note>{{ __('cross_seeding.now.adding_reuses_the_files') }}</x-design::note>
            <x-operator::offered-action :label="__('cross_seeding.now.add')" tap="searchAndSeed()" :offer="$this->offered(SearchingForCrossSeeds::Search)" />
        @elseif ($this->answer()->client->notOffered !== '')
            <x-design::note>{{ __($this->answer()->client->notOffered) }}</x-design::note>
        @endif
        <x-design::note>{{ __('cross_seeding.now.the_proof_is_one_search') }}</x-design::note>
        <x-operator::offered-action :label="__('cross_seeding.now.prove')" tap="prove()" tone="tonal" :offer="$this->offered(SearchingForCrossSeeds::Prove)" />
    @endunless
    <x-design::action :label="__('health.ask_again')" tap="askAgain()" tone="tonal" />
</x-operator::content>
@else
    <x-operator::what-stopped-the-reading
        :settings-would-not-open="$this->theSettingsWouldNotOpen"
        :went="$this->answer()->went"
        :goes="$this->goes()"
    />
@endif

<x-operator::screen-closes :goes="$this->goes()" :here="$this->itsTab()" :marks="$this->marks()" />
