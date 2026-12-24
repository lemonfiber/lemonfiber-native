@use('Modules\Operator\Internal\AGlossedWord')
@use('Modules\Kernel\Api\ActingOnTheAnnounces')
<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :words="$this->wordsOnThisScreen(AGlossedWord::Tracker)" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
    <x-design::title>{{ __('announces.title') }}</x-design::title>
    <x-design::notice :tone="$this->answer()->tone">
        <x-design::strong>{{ __($this->answer()->stateSaid) }}</x-design::strong>
        <x-design::body>{{ __('announces.watcher', ['watcher' => $this->answer()->watcher]) }}</x-design::body>
    </x-design::notice>
    @if ($this->answer()->proof !== null)
        <x-operator::its-proof :proof="$this->answer()->proof" />
    @endif

    @if ($this->howTheWorkGoes()->stands->went->cameBack())
        @if ($this->howTheWorkGoes()->stands->isWorking())
            <x-design::standing :said="__('announces.now.running')" tone="working" />
            <x-operator::following-a-job :said="$this->whatItSays()" />
        @elseif ($this->howTheWorkGoes()->stands->hasEnded())
            <x-operator::why-it-ended :stands="$this->howTheWorkGoes()->stands" />
            <x-design::notice tone="unknown">
                <x-design::strong>{{ __('announces.now.no_outcome') }}</x-design::strong>
            </x-design::notice>
        @elseif ($this->howTheWorkGoes()->refused !== null)
            <x-design::notice>
                <x-design::strong>{{ __('announces.now.refused') }}</x-design::strong>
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
    @if ($this->answer()->reloaded->said !== '')
        <x-design::notice tone="quiet">
            <x-design::strong>{{ __($this->answer()->reloaded->said, $this->answer()->reloaded->with) }}</x-design::strong>
        </x-design::notice>
    @endif
    @if ($this->answer()->replayed->said !== '')
        <x-design::notice :tone="$this->answer()->replayed->tone">
            <x-design::strong>{{ __($this->answer()->replayed->said, $this->answer()->replayed->with) }}</x-design::strong>
            @forelse ($this->answer()->replayed->passedOver as $passedOver)
                <x-design::body>{{ __('announces.replay.passed_over', ['filter' => $passedOver->filter, 'why' => $passedOver->why]) }}</x-design::body>
            @empty
                {{-- Nothing: only a line no filter caught names the filters that passed it over. --}}
            @endforelse
        </x-design::notice>
    @endif

    <x-design::section :label="__('announces.channels')">
        @forelse ($this->answer()->channels as $channel)
            <x-design::notice :tone="$channel->tone">
                <x-design::strong>{{ __('announces.channel.named', ['name' => $channel->name, 'network' => $channel->network]) }}</x-design::strong>
                <x-design::body>{{ __($channel->stateSaid) }}</x-design::body>
                <x-design::body>{{ __('announces.channel.tracker', ['tracker' => $channel->tracker]) }}</x-design::body>
                @if ($channel->lastLine->said !== '')
                    <x-design::body>{{ __('announces.channel.last_line', ['ago' => trans_choice($channel->lastLine->said, $channel->lastLine->count)]) }}</x-design::body>
                @else
                    <x-design::body>{{ __('announces.channel.no_line') }}</x-design::body>
                @endif
            </x-design::notice>
        @empty
            <x-design::row :headline="__('announces.no_channels')" />
        @endforelse
    </x-design::section>

    <x-design::section :label="__('announces.filters')">
        @forelse ($this->answer()->filters as $filter)
            <x-design::notice :tone="$filter->tone">
                <x-design::strong>{{ $filter->name }}</x-design::strong>
                <x-design::body>{{ __($filter->stateSaid) }}</x-design::body>
                <x-design::body>{{ __('announces.filter.destination', ['destination' => $filter->destination]) }}</x-design::body>
                @if ($filter->cap !== null)
                    <x-design::body>{{ __('announces.filter.grabs_capped', ['grabs' => $filter->grabs, 'cap' => $filter->cap, 'window' => trans_choice($filter->windowSaid, $filter->windowCount)]) }}</x-design::body>
                @else
                    <x-design::body>{{ __('announces.filter.grabs', ['grabs' => $filter->grabs]) }}</x-design::body>
                @endif
                @if ($filter->lastMatched->said !== '')
                    <x-design::body>{{ __('announces.filter.last_matched', ['ago' => trans_choice($filter->lastMatched->said, $filter->lastMatched->count)]) }}</x-design::body>
                @else
                    <x-design::body>{{ __('announces.filter.never_matched') }}</x-design::body>
                @endif
            </x-design::notice>
        @empty
            <x-design::row :headline="__('announces.no_filters')" />
        @endforelse
    </x-design::section>

    <x-design::section :label="__('announces.held')">
        @forelse ($this->answer()->held as $held)
            <x-design::row :headline="$held->release" :supporting="__($held->said, $held->with)" />
        @empty
            <x-design::row :headline="__('announces.none_held')" />
        @endforelse
    </x-design::section>

    <x-design::body>{{ trans_choice('announces.unparsed', $this->answer()->unparsed) }}</x-design::body>

    <x-design::section :label="__('announces.destinations')">
        @forelse ($this->answer()->destinations as $destination)
            @if ($destination->something !== '')
                <x-design::row :headline="$destination->name" :supporting="__($destination->something)" />
            @elseif ($destination->taken)
                <x-design::row :headline="$destination->name" :supporting="__('announces.credential.taken')" />
            @else
                <x-design::notice tone="trouble">
                    <x-design::strong>{{ __('announces.credential.refused', ['name' => $destination->name]) }}</x-design::strong>
                    <x-operator::emphasis>{{ $destination->why }}</x-operator::emphasis>
                </x-design::notice>
            @endif
        @empty
            <x-design::row :headline="__('announces.no_destinations')" />
        @endforelse
    </x-design::section>

    @unless ($this->howTheWorkGoes()->stands->isWorking())
        <x-design::section :label="__('announces.replay.title')">
            <x-design::body>{{ __('announces.now.a_replay_grabs_nothing') }}</x-design::body>
            <native:outlined-text-input
                native:model="line"
                label="{{ __('announces.replay.line_label') }}"
                placeholder="{{ __('announces.replay.line_placeholder') }}"
            />
            <x-design::chips>
                @forelse ($this->trackersToReplayOn() as $tracker)
                    <x-design::chip :label="$tracker->word" :tap="$this->tapping('replayOn', $tracker->word)" :chosen="$tracker->chosen" />
                @empty
                    <x-design::note>{{ __('announces.replay.no_trackers') }}</x-design::note>
                @endforelse
            </x-design::chips>
            <x-design::chips>
                <x-design::chip :label="__('announces.replay.every_filter')" :tap="$this->tapping('replayThrough', '')" :chosen="$this->filter === ''" />
                @forelse ($this->filtersToReplayThrough() as $filter)
                    <x-design::chip :label="$filter->word" :tap="$this->tapping('replayThrough', $filter->word)" :chosen="$filter->chosen" />
                @empty
                    {{-- Nothing: every filter stays offered, on the chip above. --}}
                @endforelse
            </x-design::chips>
            <x-operator::offered-action :label="__('announces.now.replay')" tap="replay()" tone="tonal" :offer="$this->offered(ActingOnTheAnnounces::Replay)" :disabled="! $this->mayReplay()" />
        </x-design::section>
        <x-design::note>{{ __('announces.now.reloading_reads_the_filters') }}</x-design::note>
        <x-operator::offered-action :label="__('announces.now.reload')" tap="reload()" tone="tonal" :offer="$this->offered(ActingOnTheAnnounces::Reload)" />
        <x-design::note>{{ __('announces.now.the_proof_is_one_line') }}</x-design::note>
        <x-operator::offered-action :label="__('announces.now.prove')" tap="prove()" tone="tonal" :offer="$this->offered(ActingOnTheAnnounces::Prove)" />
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
