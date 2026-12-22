@use('Modules\Kernel\Api\AMembersAct')
@use('Modules\Stacks\Api\AStacksScreen')
@use('Modules\Operator\Api\HowTheColumnScrolls')
<x-operator::screen-opens :title="$this->title()->title->poster->titled ?? ''" :back="$this->hasAWayBack()" :signed-in="$this->maySignOut()" />

<x-operator::content :scrolls="HowTheColumnScrolls::PulledDownToReadAgain">

@if (! $this->title()->isSignedIn)
    <x-design::body>{{ __('household.signed_out') }}</x-design::body>
    <x-design::action :label="__('connection.sign_in')" :goes="$this->signIn()" />
@elseif ($this->title()->title !== null)
    {{-- The title as the core answered it for this member: its poster, Play,
         and what it is. A part the core did not state is not drawn. Play is
         never hidden; where it cannot be pressed, the reason is beside it, in
         the core's words where the core gave one; where it was pressed and
         did not play, or stopped, the household's words say why. --}}
    <x-household::poster :poster="$this->title()->title->poster" />
    <x-design::action :label="__('household.title.play')" :answersTo="__('household.title.play_named', ['title' => $this->title()->title->poster->titled])" tap="play()" :disabled="! $this->title()->title->playing->canPlay()" />
    <x-household::why-play-waits :playing="$this->title()->title->playing" />
    <x-household::not-working-now :now="$this->whatIsNotWorking(AMembersAct::Play)" />
    @if ($this->playingSaid !== '')
        <x-design::note>{{ __($this->playingSaid) }}</x-design::note>
    @endif
    @if ($this->title()->title->flags !== null && $this->subtitlesToFlag()->each !== [])
        {{-- A film's own subtitle may be flagged as wrong, where the house
             offers it and names a language to flag in. --}}
        <x-design::action :label="__('household.subtitle_flag.open')" :answers-to="__('household.subtitle_flag.open_named', ['title' => $this->title()->title->poster->titled])" :tap="$this->tapping('flagTheSubtitlesOf', $this->title()->title->flags)" tone="tonal" />
    @endif
    @if ($this->title()->title->about !== '')
        <x-design::body>{{ $this->title()->title->about }}</x-design::body>
    @endif
    @if ($this->title()->title->runs !== null)
        <x-design::note>{{ __($this->title()->title->runs->key, $this->title()->title->runs->filling) }}</x-design::note>
    @endif
    @if ($this->title()->title->certificate !== '')
        <x-design::note>{{ __('household.title.certificate', ['certificate' => $this->title()->title->certificate]) }}</x-design::note>
    @endif
    @if ($this->title()->title->released !== null)
        <x-design::note>{{ __($this->title()->title->released->key, [...$this->title()->title->released->filling, 'month' => __($this->title()->title->released->month)]) }}</x-design::note>
    @endif
    <x-household::genres :genres="$this->title()->title->genres" />
    @forelse ($this->title()->title->seasons as $season)
        {{-- A series' seasons in the core's order, each episode with its own
             Play, never hidden either. --}}
        <x-design::heading>{{ $season->named }}</x-design::heading>
        @forelse ($season->episodes as $episode)
            <x-design::strong>{{ __($episode->headed->key, $episode->headed->filling) }}</x-design::strong>
            @if ($episode->runs !== null)
                <x-design::note>{{ __($episode->runs->key, $episode->runs->filling) }}</x-design::note>
            @endif
            @if ($episode->about !== '')
                <x-design::body>{{ $episode->about }}</x-design::body>
            @endif
            <x-design::action :label="__('household.title.play')" :answers-to="__('household.title.play_named', ['title' => $episode->titled])" :tap="$this->tapping('playTheEpisode', $episode->id)" :disabled="! $episode->playing->canPlay()" tone="tonal" />
            <x-household::why-play-waits :playing="$episode->playing" />
            @if ($this->subtitlesToFlag()->each !== [])
                <x-design::action :label="__('household.subtitle_flag.open')" :answers-to="__('household.subtitle_flag.open_named', ['title' => $episode->titled])" :tap="$this->tapping('flagTheSubtitlesOf', $episode->id)" tone="tonal" />
            @endif
        @empty
            {{-- A season the core lists with no episodes in it says so. --}}
            <x-design::note>{{ __('household.title.no_episodes') }}</x-design::note>
        @endforelse
    @empty
        {{-- Anything but a series has no seasons, and draws nothing for them. --}}
    @endforelse
@elseif ($this->title()->stopped !== null)
    <x-design::notice tone="unknown">
        <x-household::what-stood-in-the-way :stopped="$this->title()->stopped" />
    </x-design::notice>

    <x-design::action :label="__('household.ask_again')" tap="askAgain()" />
    @if ($this->title()->stopped?->isPutRightInTheAppsSettings())
        <x-design::action :label="__('connection.open_settings')" tap="openTheAppsSettings()" />
        @if ($this->theSettingsWouldNotOpen)
            <x-design::note>{{ __('connection.settings_would_not_open') }}</x-design::note>
        @endif
    @endif
@else
    {{-- The core says it is not on this member's shelf: outside their limits,
         or not in the house. The two are one answer, and Home is where to go. --}}
    <x-design::body>{{ __('household.title.absent') }}</x-design::body>
    <x-design::action :label="__('household.title.to_home')" :goes="$this->goes()->to(AStacksScreen::Shelf)" tone="tonal" />
@endif
</x-operator::content>

{{-- A wrong subtitle on the film or episode, flagged in one of the
     household's subtitle languages by the name the house gives it. The
     answer is the core's, in household words. --}}
<native:bottom-sheet :visible="$this->flagging !== ''" detents="medium" @dismiss="keepTheSubtitles()">
    <native:column class="w-full gap-4 p-4">
        @if ($this->flagging !== '')
            <x-design::title>{{ __('household.subtitle_flag.title', ['title' => $this->flaggingTitled]) }}</x-design::title>
            <x-design::body>{{ __('household.subtitle_flag.how') }}</x-design::body>

            @forelse ($this->subtitlesToFlag()->each as $language)
                <x-design::action :label="__($language->said, ['language' => $language->named])" :tap="$this->tapping('flagIn', $language->word)" tone="tonal" />
            @empty
                {{-- Nothing: the sheet opens only where there is a language. --}}
            @endforelse

            @if ($this->flagged?->said !== null)
                <x-design::body>{{ __($this->flagged->said, ['language' => $this->flagged->language]) }}</x-design::body>
            @endif

            @if ($this->flagged?->stopped !== null)
                <x-design::notice tone="trouble">
                    <x-household::what-stood-in-the-way :stopped="$this->flagged->stopped" />
                </x-design::notice>
            @endif
        @endif
    </native:column>
</native:bottom-sheet>

<x-household::screen-closes :goes="$this->goes()" :here="$this->itsTab()" />
