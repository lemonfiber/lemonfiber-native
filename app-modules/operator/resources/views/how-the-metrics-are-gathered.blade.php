<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
    <x-design::title>{{ __('metrics.title') }}</x-design::title>
    <x-design::notice :tone="$this->answer()->tone">
        <x-design::strong>{{ __($this->answer()->stateSaid) }}</x-design::strong>
        <x-design::body>{{ __($this->answer()->remedy) }}</x-design::body>
        <x-design::body>{{ __($this->answer()->hosted ? 'metrics.hosted' : 'metrics.not_hosted') }}</x-design::body>
    </x-design::notice>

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

    <x-design::section :label="__('metrics.store.title')">
        <x-design::note>{{ __('metrics.store.kept_for', ['days' => $this->answer()->keepDays]) }}</x-design::note>
        @if ($this->answer()->held !== null)
            <x-design::body>{{ __('metrics.store.holds', ['figure' => $this->answer()->held->figure, 'unit' => __($this->answer()->held->unit)]) }}</x-design::body>
        @endif
        @if ($this->answer()->projected !== null)
            <x-design::body>{{ __('metrics.store.projected', ['figure' => $this->answer()->projected->figure, 'unit' => __($this->answer()->projected->unit)]) }}</x-design::body>
        @endif
    </x-design::section>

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
