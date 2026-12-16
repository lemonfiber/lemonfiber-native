@use('Modules\Kernel\Api\CountingWhatIsPlayed')
@use('Modules\Operator\Internal\AGlossedWord')
@use('Modules\Stacks\Api\AStacksScreen')
<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :words="$this->wordsOnThisScreen(AGlossedWord::MediaServer)" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
    <x-design::title>{{ __('playback.title') }}</x-design::title>
    <x-design::notice :tone="$this->answer()->tone">
        <x-design::strong>{{ __($this->answer()->stateSaid) }}</x-design::strong>
        <x-design::body>{{ __($this->answer()->hosted ? 'playback.hosted' : 'playback.not_hosted') }}</x-design::body>
    </x-design::notice>
    @if ($this->answer()->proof !== null)
        <x-operator::its-proof :proof="$this->answer()->proof" />
    @endif
    @if ($this->answer()->stale)
        <x-design::notice tone="trouble">
            <x-design::strong>{{ __('playback.stale') }}</x-design::strong>
        </x-design::notice>
    @endif
    @if ($this->answer()->lastHeard->said !== '')
        <x-design::body>{{ __('playback.last_heard', ['ago' => trans_choice($this->answer()->lastHeard->said, $this->answer()->lastHeard->count)]) }}</x-design::body>
    @else
        <x-design::body>{{ __('playback.never_heard') }}</x-design::body>
    @endif
    <x-design::note>{{ __('playback.names_nobody') }}</x-design::note>

    @if ($this->howTheWorkGoes()->stands->went->cameBack())
        @if ($this->howTheWorkGoes()->stands->isWorking())
            <x-design::standing :said="__('playback.now.running')" tone="working" />
            <x-operator::following-a-job :said="$this->whatItSays()" />
        @elseif ($this->howTheWorkGoes()->stands->hasEnded())
            <x-operator::why-it-ended :stands="$this->howTheWorkGoes()->stands" />
            <x-design::notice tone="unknown">
                <x-design::strong>{{ __('playback.now.no_outcome') }}</x-design::strong>
            </x-design::notice>
        @elseif ($this->howTheWorkGoes()->refused !== null)
            <x-design::notice>
                <x-design::strong>{{ __('playback.now.refused') }}</x-design::strong>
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

    <x-design::section :label="__('playback.backfill.title')">
        <x-design::body>{{ __($this->answer()->reportingSaid) }}</x-design::body>
        @if ($this->answer()->horizon->said !== '')
            <x-design::body>{{ __('playback.backfill.horizon', ['ago' => trans_choice($this->answer()->horizon->said, $this->answer()->horizon->count)]) }}</x-design::body>
        @endif
        @if ($this->answer()->backfillDone)
            <x-design::body>{{ __('playback.backfill.done') }}</x-design::body>
        @elseif ($this->answer()->backfillAsked)
            <x-design::body>{{ __('playback.backfill.asked') }}</x-design::body>
        @else
            <x-design::body>{{ __('playback.backfill.not_asked') }}</x-design::body>
        @endif
        @if ($this->answer()->reached->said !== '')
            <x-design::body>{{ __('playback.backfill.reached', ['ago' => trans_choice($this->answer()->reached->said, $this->answer()->reached->count)]) }}</x-design::body>
        @endif
    </x-design::section>

    <x-design::section :label="__('playback.days.title')">
        <x-design::note>{{ __('playback.days.kept_for', ['days' => $this->answer()->keepDays]) }}</x-design::note>
        @forelse ($this->answer()->days as $day)
            <x-design::row :headline="$day->day" :supporting="trans_choice('playback.days.plays', $day->plays) . ' · ' . trans_choice('playback.days.minutes', $day->minutes)" />
        @empty
            <x-design::row :headline="__('playback.days.none')" />
        @endforelse
    </x-design::section>

    @unless ($this->howTheWorkGoes()->stands->isWorking())
        @unless ($this->answer()->backfillDone)
            <x-design::note>{{ __('playback.now.backfill_reads_the_server') }}</x-design::note>
            <x-operator::offered-action :label="__('playback.now.backfill')" tap="backfill()" tone="tonal" :offer="$this->offered(CountingWhatIsPlayed::Backfill)" />
        @endunless
        <x-design::note>{{ __('playback.now.the_proof_reads_one_play_back') }}</x-design::note>
        <x-operator::offered-action :label="__('playback.now.prove')" tap="prove()" tone="tonal" :offer="$this->offered(CountingWhatIsPlayed::Prove)" />
    @endunless
    <x-operator::quiet-action :label="__('playback.settings.title')" :goes="$this->goes()->to(AStacksScreen::PlaybackSettings)" />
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
