@use('Modules\Kernel\Api\CleaningUpWhatIsIdle')
<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
    <x-design::title>{{ __('cleanup.title') }}</x-design::title>
    <x-design::notice :tone="$this->answer()->tone">
        <x-design::strong>{{ __($this->answer()->stateSaid) }}</x-design::strong>
        <x-design::body>{{ trans_choice('cleanup.idle_days', $this->answer()->idleDays) }}</x-design::body>
    </x-design::notice>
    @if ($this->answer()->proof !== null)
        <x-operator::its-proof :proof="$this->answer()->proof" />
    @endif
    @if ($this->answer()->refused !== '')
        <x-design::notice tone="attention">
            <x-design::strong>{{ __('cleanup.refused') }}</x-design::strong>
            <x-design::body>{{ $this->answer()->refused }}</x-design::body>
        </x-design::notice>
    @endif
    <x-design::note>{{ __('cleanup.names_nobody') }}</x-design::note>

    @if ($this->howTheWorkGoes()->stands->went->cameBack())
        @if ($this->howTheWorkGoes()->stands->isWorking())
            <x-design::standing :said="__('cleanup.now.running')" tone="working" />
            <x-operator::following-a-job :said="$this->whatItSays()" />
        @elseif ($this->howTheWorkGoes()->stands->hasEnded())
            <x-operator::why-it-ended :stands="$this->howTheWorkGoes()->stands" />
            <x-design::notice tone="unknown">
                <x-design::strong>{{ __('cleanup.now.no_outcome') }}</x-design::strong>
            </x-design::notice>
        @elseif ($this->howTheWorkGoes()->refused !== null)
            <x-design::notice>
                <x-design::strong>{{ __('cleanup.now.refused') }}</x-design::strong>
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

    <x-design::section :label="__('cleanup.plan.title')">
        @if ($this->answer()->nothingMatches)
            <x-design::body>{{ __('cleanup.plan.nothing_matches') }}</x-design::body>
        @elseif ($this->answer()->plan === '')
            <x-design::body>{{ __('cleanup.plan.none') }}</x-design::body>
        @else
            <x-design::body>{{ __('cleanup.plan.drawn', ['ago' => trans_choice($this->answer()->drawn->said, $this->answer()->drawn->count)]) }}</x-design::body>
            <x-design::body>{{ trans_choice('cleanup.plan.reclaims', $this->answer()->files, ['figure' => $this->answer()->reclaims?->figure, 'unit' => __($this->answer()->reclaims?->unit ?? '')]) }}</x-design::body>
        @endif
    </x-design::section>

    @forelse ($this->answer()->titles as $title)
        <x-design::card>
            <x-design::strong>{{ $title->title }}</x-design::strong>
            <x-design::note>{{ __($title->kindSaid) }} · {{ $title->curator }}</x-design::note>
            @forelse ($title->candidates as $candidate)
                <x-design::row
                    :headline="$candidate->path"
                    :supporting="__('cleanup.candidate.size', ['figure' => $candidate->size->figure, 'unit' => __($candidate->size->unit)]) . ($candidate->episodes === [] ? '' : ' · ' . implode(', ', $candidate->episodes))"
                />
                <x-design::note>{{ __($candidate->ruleSaid) }}</x-design::note>
                <x-design::note>{{ __('cleanup.candidate.evidence', ['ago' => trans_choice($candidate->lastPlayed->said, $candidate->lastPlayed->count), 'finished' => trans_choice('cleanup.candidate.finished', $candidate->finished)]) }}</x-design::note>
            @empty
                <x-design::note>{{ __('cleanup.candidate.none') }}</x-design::note>
            @endforelse
        </x-design::card>
    @empty
    @endforelse

    <x-design::section :label="__('cleanup.applied.title')">
        @if ($this->answer()->applied->said !== '')
            <x-design::note>{{ __('cleanup.applied.when', ['ago' => trans_choice($this->answer()->applied->said, $this->answer()->applied->count)]) }}</x-design::note>
        @endif
        @forelse ($this->answer()->cleaned as $file)
            <x-design::row :headline="$file->title" :supporting="$file->path . ' · ' . __($file->cameToSaid)" :tone="$file->tone" />
            @if ($file->why !== '')
                <x-design::note>{{ __('cleanup.applied.why', ['why' => $file->why]) }}</x-design::note>
            @endif
        @empty
            <x-design::row :headline="__('cleanup.applied.none')" />
        @endforelse
    </x-design::section>

    @unless ($this->howTheWorkGoes()->stands->isWorking())
        @if ($this->isConfirming())
            <x-design::notice tone="attention">
                <x-design::strong>{{ trans_choice('cleanup.confirm.removes', $this->answer()->files, ['figure' => $this->answer()->reclaims?->figure, 'unit' => __($this->answer()->reclaims?->unit ?? '')]) }}</x-design::strong>
                <x-design::body>{{ __('cleanup.confirm.only_this_plan') }}</x-design::body>
                <x-design::body>{{ __('cleanup.confirm.what_stays') }}</x-design::body>
            </x-design::notice>
            <x-operator::offered-action :label="__('cleanup.confirm.remove')" tap="apply()" :offer="$this->offered(CleaningUpWhatIsIdle::Apply)" />
            <x-design::action :label="__('cleanup.confirm.keep')" tap="keep()" tone="tonal" />
        @else
            @if ($this->answer()->held)
                <x-design::note>{{ __('cleanup.now.held') }}</x-design::note>
            @elseif ($this->answer()->notOffered !== '')
                <x-design::note>{{ __($this->answer()->notOffered) }}</x-design::note>
            @elseif ($this->mayConfirm())
                <x-design::action :label="__('cleanup.now.review')" tap="confirm()" tone="tonal" />
            @endif
            <x-design::note>{{ __('cleanup.now.a_plan_removes_nothing') }}</x-design::note>
            <x-operator::offered-action :label="__('cleanup.now.plan')" tap="drawAPlan()" tone="tonal" :offer="$this->offered(CleaningUpWhatIsIdle::Plan)" />
            <x-design::note>{{ __('cleanup.now.the_proof_reads_the_sources') }}</x-design::note>
            <x-operator::offered-action :label="__('cleanup.now.prove')" tap="prove()" tone="tonal" :offer="$this->offered(CleaningUpWhatIsIdle::Prove)" />
        @endif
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
