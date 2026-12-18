@use('Modules\Operator\Internal\AGlossedWord')
@use('Modules\Kernel\Api\GatheringWhatIsMeasured')
<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :words="$this->wordsOnThisScreen(AGlossedWord::Dashboard, AGlossedWord::Plugin)" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
    <x-design::title>{{ __('metrics.title') }}</x-design::title>
    <x-design::notice :tone="$this->answer()->tone">
        <x-design::strong>{{ __($this->answer()->stateSaid) }}</x-design::strong>
        <x-design::body>{{ __($this->answer()->remedy) }}</x-design::body>
        <x-design::body>{{ __($this->answer()->hosted ? 'metrics.hosted' : 'metrics.not_hosted') }}</x-design::body>
    </x-design::notice>
    @if ($this->answer()->proof !== null)
        <x-operator::its-proof :proof="$this->answer()->proof" />
    @endif

    @if ($this->howTheWorkGoes()->stands->went->cameBack())
        @if ($this->howTheWorkGoes()->stands->isWorking())
            <x-design::standing :said="__('metrics.now.running')" tone="working" />
            <x-operator::following-a-job :said="$this->whatItSays()" />
        @elseif ($this->howTheWorkGoes()->stands->hasEnded())
            <x-operator::why-it-ended :stands="$this->howTheWorkGoes()->stands" />
            <x-design::notice tone="unknown">
                <x-design::strong>{{ __('metrics.now.no_outcome') }}</x-design::strong>
            </x-design::notice>
        @elseif ($this->howTheWorkGoes()->refused !== null)
            <x-design::notice>
                <x-design::strong>{{ __('metrics.now.refused') }}</x-design::strong>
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

    <x-design::section :label="__('metrics.targets.title')">
        @forelse ($this->answer()->targets as $target)
            <x-design::row
                :headline="$target->service"
                :supporting="__($target->stateSaid) . ' · ' . ($target->lastScrape->said !== '' ? __('metrics.targets.last_scrape', ['ago' => trans_choice($target->lastScrape->said, $target->lastScrape->count)]) : __('metrics.targets.never'))"
                :tone="$target->tone"
            />
            @if ($target->down)
                <x-design::note>{{ __('metrics.targets.down_remedy', ['service' => $target->service]) }}</x-design::note>
            @endif
            @if ($target->why !== '')
                <x-design::note>{{ __('metrics.targets.why', ['why' => $target->why]) }}</x-design::note>
            @endif
            @if ($target->missing !== [])
                <x-design::note>{{ __('metrics.targets.missing', ['series' => implode(', ', $target->missing)]) }}</x-design::note>
            @endif
            @if ($target->dropped > 0)
                <x-design::note>{{ trans_choice('metrics.targets.dropped', $target->dropped) }}</x-design::note>
            @endif
        @empty
            <x-design::row :headline="__('metrics.targets.none')" />
        @endforelse
    </x-design::section>

    <x-design::section :label="__('metrics.dashboards.title')">
        <x-design::body>{{ __('metrics.dashboards.drawn_on_the_web') }}</x-design::body>
        @if ($this->answer()->unaddressed !== '')
            <x-design::note>{{ $this->answer()->unaddressed }}</x-design::note>
        @endif
        @forelse ($this->answer()->dashboards as $dashboard)
            <x-design::row :headline="$dashboard->title" :supporting="$dashboard->name" :tone="$dashboard->tone" />
            @if ($dashboard->empty !== [])
                <x-design::note>{{ __('metrics.dashboards.empty', ['panels' => implode(', ', $dashboard->empty)]) }}</x-design::note>
            @endif
            @if ($dashboard->changedByHand)
                <x-design::note>{{ __('metrics.dashboards.changed_by_hand') }}</x-design::note>
            @endif
            @if ($dashboard->address !== '')
                <x-design::verbatim>{{ $dashboard->address }}</x-design::verbatim>
                <x-design::action :label="__('metrics.dashboards.open')" :answers-to="__('metrics.dashboards.open_named', ['title' => $dashboard->title])" :tap="$this->tapping('openTheDashboard', $dashboard->name)" tone="tonal" />
                @if ($this->wouldNotOpen === $dashboard->name)
                    <x-design::note>{{ __('metrics.dashboards.would_not_open') }}</x-design::note>
                @endif
                <x-design::scannable :rows="$dashboard->squares" :missing="__('metrics.dashboards.no_code')" />
                <x-design::note>{{ __('metrics.dashboards.scan') }}</x-design::note>
            @else
                <x-design::note>{{ __('metrics.dashboards.no_address') }}</x-design::note>
            @endif
        @empty
            <x-design::row :headline="__('metrics.dashboards.none')" />
        @endforelse
        @if ($this->answer()->renderer->plugin === '')
            <x-design::body>{{ __('metrics.renderer.none') }}</x-design::body>
        @else
            <x-design::body>{{ __('metrics.renderer.draws', ['plugin' => $this->answer()->renderer->plugin]) }}</x-design::body>
            @if ($this->answer()->renderer->notAsGenerated !== [])
                <x-design::note>{{ __('metrics.renderer.not_as_generated', ['dashboards' => implode(', ', $this->answer()->renderer->notAsGenerated)]) }}</x-design::note>
            @endif
        @endif
    </x-design::section>

    <x-design::section :label="__('metrics.store.title')">
        <x-design::note>{{ __('metrics.store.kept_for', ['days' => $this->answer()->keepDays]) }}</x-design::note>
        @if ($this->answer()->held !== null)
            <x-design::body>{{ __('metrics.store.holds', ['figure' => $this->answer()->held->figure, 'unit' => __($this->answer()->held->unit)]) }}</x-design::body>
        @endif
        @if ($this->answer()->projected !== null)
            <x-design::body>{{ __('metrics.store.projected', ['figure' => $this->answer()->projected->figure, 'unit' => __($this->answer()->projected->unit)]) }}</x-design::body>
        @endif
    </x-design::section>

    @unless ($this->howTheWorkGoes()->stands->isWorking())
        <x-design::note>{{ __('metrics.now.regenerating_puts_back') }}</x-design::note>
        <x-operator::offered-action :label="__('metrics.now.regenerate')" tap="regenerate()" tone="tonal" :offer="$this->offered(GatheringWhatIsMeasured::Regenerate)" />
        <x-design::note>{{ __('metrics.now.the_proof_checks') }}</x-design::note>
        <x-operator::offered-action :label="__('metrics.now.prove')" tap="prove()" tone="tonal" :offer="$this->offered(GatheringWhatIsMeasured::Prove)" />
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
