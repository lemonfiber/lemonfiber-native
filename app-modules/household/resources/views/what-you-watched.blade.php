@use('Modules\Kernel\Api\TheWordsForSomethingElse')
@use('Modules\Operator\Api\HowTheColumnScrolls')
<x-operator::screen-opens :title="__('household.watched.title')" :back="$this->hasAWayBack()" :signed-in="$this->maySignOut()" />

<x-operator::content :scrolls="HowTheColumnScrolls::PulledDownToReadAgain">

@if ($this->answer()->cameBack())
    @if ($this->answer()->isKept())
        @if ($this->answer()->begins->saysWhen())
            <x-design::note>{{ __('household.watched.begins', ['when' => trans_choice($this->answer()->begins->said, $this->answer()->begins->count)]) }}</x-design::note>
        @endif

        @forelse ($this->answer()->plays as $play)
            <x-design::card>
                @if ($play->series !== '')
                    <x-design::strong>{{ $play->series }}</x-design::strong>
                    <x-design::body>{{ __($play->named->key, $play->named->filling) }}</x-design::body>
                @else
                    <x-design::strong>{{ $play->title }}</x-design::strong>
                @endif
                <x-design::note>{{ __('household.watched.started', ['when' => trans_choice($play->watched->said, $play->watched->count)]) }}</x-design::note>
                <x-design::note>{{ __($play->got->key, $play->got->filling) }}</x-design::note>
            </x-design::card>
        @empty
            <x-design::body>{{ __('household.watched.nothing_yet') }}</x-design::body>
        @endforelse

        @if ($this->mayHide())
            <x-design::note>{{ __('household.watched.hiding_says') }}</x-design::note>
            <x-design::action :label="__('household.watched.hide')" tap="hide()" tone="tonal" />
        @endif
    @elseif ($this->answer()->isHidden())
        <x-design::card>
            <x-design::strong>{{ __('household.watched.hidden') }}</x-design::strong>
            <x-design::body>{{ __('household.watched.hidden_says') }}</x-design::body>
        </x-design::card>
        @if ($this->mayHide())
            <x-design::action :label="__('household.watched.show_again')" tap="showAgain()" />
        @endif
    @elseif ($this->answer()->isOff())
        <x-design::card>
            <x-design::strong>{{ __('household.watched.off') }}</x-design::strong>
            <x-design::body>{{ __('household.watched.off_says') }}</x-design::body>
        </x-design::card>
    @else
        {{-- How it is kept is a word this app has no word for. --}}
        <x-design::card>
            <x-design::strong>{{ __(TheWordsForSomethingElse::SAID) }}</x-design::strong>
        </x-design::card>
    @endif

    <x-design::action :label="__('household.ask_again')" tap="askAgain()" tone="tonal" />
@elseif ($this->answer()->stopped !== null)
    <x-design::notice tone="unknown">
        <x-household::what-stood-in-the-way :stopped="$this->answer()->stopped" />
    </x-design::notice>

    <x-design::action :label="__('household.ask_again')" tap="askAgain()" />
    @if ($this->answer()->stopped?->isPutRightInTheAppsSettings())
        <x-design::action :label="__('connection.open_settings')" tap="openTheAppsSettings()" />
        @if ($this->theSettingsWouldNotOpen)
            <x-design::note>{{ __('connection.settings_would_not_open') }}</x-design::note>
        @endif
    @endif
@else
    <x-design::body>{{ __('household.signed_out') }}</x-design::body>
    <x-design::action :label="__('connection.sign_in')" :goes="$this->signIn()" />
@endif

@if ($this->waitsForTheNextFrame())
    <x-design::the-next-frame />
@endif
</x-operator::content>

<x-household::screen-closes :goes="$this->goes()" :here="$this->itsTab()" />
