@use('Modules\Operator\Internal\AGlossedWord')
@use('Modules\Kernel\Api\AskingThemIn')
@use('Modules\Stacks\Api\AStacksScreen')
<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :words="$this->wordsOnThisScreen(AGlossedWord::MediaServer)" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
    <x-design::title>{{ __('stacks.invitation.road_in') }}</x-design::title>

    @if ($this->answer()->signsIn !== null)
        {{-- The media server signs its own people in, so nobody is invited: in
             the invitation's place, the stack's words on where an account is
             made, and the address as text and as a code. --}}
        <x-operator::where-people-sign-in :there="$this->answer()->signsIn" />
    @elseif ($this->reset === null)
    {{-- The whole decision, in the stack's terms: a name, the libraries,
         an age, and what becomes of material with no rating. Nothing about
         how the media server stores any of it. --}}
    <x-design::card>
        <native:outlined-text-input native:model="name" label="{{ __('stacks.invitation.name') }}" supporting="{{ __('stacks.invitation.name_is') }}" />
        <native:outlined-text-input native:model="libraries" label="{{ __('stacks.invitation.libraries') }}" supporting="{{ __('stacks.invitation.libraries_are') }}" />
        <native:outlined-text-input native:model="age" label="{{ __('stacks.invitation.age') }}" supporting="{{ __('stacks.invitation.age_is') }}" />

        {{-- What becomes of unrated material, as chips: the one chosen here is
             marked, and leaving it to the stack is a choice of its own. --}}
        <x-design::note>{{ __('stacks.invitation.unrated_is', ['choice' => __($this->unratedChoice()->said)]) }}</x-design::note>
        <x-design::chips>
            @forelse ($this->unratedChoice()->offered as $choice)
                <x-design::chip :label="__($choice->said)" :tap="$this->tapping('unratedIs', $choice->word)" :chosen="$choice->chosen" />
            @empty
                {{-- Nothing: every case of the choice is always offered. --}}
            @endforelse
        </x-design::chips>

        <x-design::toggle :label="__('stacks.invitation.one_time.ask')" :on="$this->inviteGivesACode" tap="inviteCodeTurned()" />
        <x-design::note>{{ __('stacks.invitation.one_time.ask_is') }}</x-design::note>
    </x-design::card>
    @endif

    @if ($this->howItIsGoing()->notAskable !== '')
        <x-design::notice>
            <x-design::strong>{{ __($this->howItIsGoing()->notAskable) }}</x-design::strong>
        </x-design::notice>
    @endif

    @if ($this->howItIsGoing()->stands->went->cameBack())
        @if ($this->howItIsGoing()->stands->isWorking())
            <x-design::standing
                :said="__('stacks.invitation.working')"
                tone="working"
            />
            <x-operator::following-a-job :said="$this->whatItSays()" />
        @elseif ($this->howItIsGoing()->stands->hasEnded())
            <x-operator::why-it-ended :stands="$this->howItIsGoing()->stands" />
            {{-- Not a failure and not a refusal: the stack has no outcome for it
                 any more. Who is in, below, is the stack's answer again. --}}
            <x-design::notice tone="unknown">
                <x-design::strong>{{ __('stacks.invitation.no_outcome', ['name' => $this->howItIsGoing()->askedFor]) }}</x-design::strong>
            </x-design::notice>
            <x-design::action :label="__('stacks.invitation.start_again')" tap="startAgain()" />
        @elseif ($this->howItIsGoing()->refusal !== null)
            {{-- The stack's answer, with the name it was about, drawn as the
                 reason it is rather than as something to try again. --}}
            <x-design::notice>
                @if (! $this->isForALostDevice())
                    <x-design::strong>{{ __('stacks.invitation.refused', ['name' => $this->howItIsGoing()->askedFor]) }}</x-design::strong>
                @endif
                <x-operator::refused-in-its-words :refused="$this->howItIsGoing()->refusal" />
            </x-design::notice>
            @if ($this->mayGoAheadForTheLostDevice())
                <x-operator::offered-action :label="__('stacks.invitation.lost.go_ahead')" tap="goAheadForTheLostDevice()" :offer="$this->offered(AskingThemIn::TakeThePasswordOff)" />
            @endif
            @if ($this->isForALostDevice())
                <x-design::action :label="__('stacks.invitation.lost.again')" tap="resetAgain()" />
            @endif
            <x-design::action :label="__('stacks.invitation.start_again')" tap="startAgain()" :tone="$this->isForALostDevice() ? 'tonal' : 'primary'" />
        @elseif ($this->howItIsGoing()->invitation !== null)
            @if ($this->howItIsGoing()->invitation->rehearsed)
                {{-- A rehearsal, said to be one before anything else, and never
                     drawn as an account that exists. --}}
                <x-design::notice>
                    <x-design::strong>{{ __($this->reset === null ? 'stacks.invitation.rehearsed' : 'stacks.invitation.lost.rehearsed', ['name' => $this->howItIsGoing()->invitation->toHand->name]) }}</x-design::strong>
                </x-design::notice>
            @endif
            <x-design::heading>{{ __($this->reset !== null && $this->howItIsGoing()->invitation->rehearsed ? 'stacks.invitation.lost.stops' : $this->howItIsGoing()->invitation->standingSaid, ['name' => $this->howItIsGoing()->invitation->toHand->name]) }}</x-design::heading>

            @if ($this->howItIsGoing()->invitation->elsewhere !== null)
                {{-- Their account is held outside the stack: they accept with
                     it there, and choose no password here. --}}
                <x-design::body>{{ __($this->howItIsGoing()->invitation->elsewhere->key, $this->howItIsGoing()->invitation->elsewhere->filling) }}</x-design::body>
            @endif
            @if ($this->howItIsGoing()->invitation->wasSharedBefore)
                <x-design::note>{{ __('stacks.invitation.elsewhere.shared_before') }}</x-design::note>
            @endif

            <x-operator::where-they-were-signed-out :signed-out="$this->howItIsGoing()->invitation->signedOut" />
            @if ($this->howItIsGoing()->invitation->signedOut->stillIn !== [] && ! $this->isForALostDevice())
                <x-design::note>{{ __('stacks.invitation.lost.if_lost') }}</x-design::note>
            @endif

            @if ($this->reset === null)
            {{-- What it grants, before it is sent. What a limit is and is not
                 goes under the limit it is about. --}}
            <x-design::section :label="__('stacks.invitation.grants')">
                @if ($this->howItIsGoing()->invitation->granted->wroteNothing)
                    <x-design::row :headline="__('stacks.invitation.grants_nothing')" />
                @else
                    @forelse ($this->howItIsGoing()->invitation->granted->libraries as $library)
                        <x-design::row :headline="$library" />
                    @empty
                        <x-design::row :headline="__('stacks.invitation.every_library')" />
                    @endforelse
                    @if ($this->howItIsGoing()->invitation->granted->limit !== '')
                        <x-design::row
                            :headline="__('stacks.invitation.limited_to', ['limit' => $this->howItIsGoing()->invitation->granted->limit])"
                            :supporting="$this->howItIsGoing()->invitation->granted->filtering"
                        />
                    @else
                        <x-design::row :headline="__('stacks.invitation.no_limit')" :supporting="$this->howItIsGoing()->invitation->granted->filtering" />
                    @endif
                    <x-design::row :headline="__('stacks.invitation.unrated_is', ['choice' => __($this->howItIsGoing()->invitation->granted->unratedSaid)])" />
                    <x-design::row :headline="__($this->howItIsGoing()->invitation->granted->requestingSaid)" />
                    <x-design::row :headline="__($this->howItIsGoing()->invitation->granted->askingSaid)" />
                @endif
            </x-design::section>

            {{-- Whether they can ask yet, which is a second service's answer. --}}
            @if ($this->howItIsGoing()->invitation->askingSaid !== $this->howItIsGoing()->invitation->granted->requestingSaid)
                <x-design::body>{{ __($this->howItIsGoing()->invitation->askingSaid) }}</x-design::body>
            @endif
            @endif

            @if ($this->howItIsGoing()->invitation->toHand->lapses)
                {{-- When it lapses, and what lapsing does. --}}
                <x-design::notice>
                    @if ($this->howItIsGoing()->invitation->elsewhere !== null)
                        <x-design::strong>{{ trans_choice('stacks.invitation.elsewhere.lapses', $this->howItIsGoing()->invitation->toHand->hours) }}</x-design::strong>
                    @else
                        <x-design::strong>{{ trans_choice($this->reset === null ? 'stacks.invitation.lapses' : 'stacks.invitation.reset_lapses', $this->howItIsGoing()->invitation->toHand->hours) }}</x-design::strong>
                    @endif
                </x-design::notice>
            @endif

            @if ($this->howItIsGoing()->invitation->notOffered !== '')
                <x-design::note>{{ __($this->howItIsGoing()->invitation->notOffered) }}</x-design::note>
            @endif

            @if ($this->howItIsGoing()->invitation->rehearsed && $this->aCodeComes())
                <x-design::note>{{ __('stacks.invitation.one_time.comes') }}</x-design::note>
            @endif

            @if ($this->reset !== null && $this->howItIsGoing()->invitation->rehearsed)
                <x-operator::offered-action :label="__('stacks.invitation.take_it_off')" tap="agreeToTheReset()" :offer="$this->offered(AskingThemIn::TakeThePasswordOff)" />
            @elseif ($this->howItIsGoing()->invitation->mayBeSent && $this->answer()->signsIn === null)
                <x-operator::offered-action :label="__('stacks.invitation.send', ['name' => $this->howItIsGoing()->invitation->toHand->name])" tap="send()" :offer="$this->offered(AskingThemIn::Invite)" />
            @endif

            @if ($this->howItIsGoing()->invitation->toHand->unjoinable !== '')
                {{-- Why there is no join link, in the stack's words. The
                     invitation stands without it. --}}
                <x-design::note>{{ $this->howItIsGoing()->invitation->toHand->unjoinable }}</x-design::note>
            @endif

            @if ($this->howItIsGoing()->invitation->toHand->handed !== null)
                {{-- With a personal link: the app's link, the page's and the
                     one-time code, then the address they sign in at afterwards.
                     Without one: the join link first where there is one, then the
                     address exactly as the stack sent it, its caution beside it,
                     and the same address as a code. --}}
                <x-design::heading>{{ __('stacks.invitation.to_hand_over') }}</x-design::heading>
                @if ($this->howItIsGoing()->invitation->wayIn?->web !== null)
                    <x-operator::a-way-in :in="$this->howItIsGoing()->invitation->wayIn" />
                    <x-design::card>
                        <x-design::strong>{{ __('stacks.invitation.page.they_sign_in') }}</x-design::strong>
                        <x-design::verbatim>{{ $this->howItIsGoing()->invitation->toHand->url }}</x-design::verbatim>
                        @if ($this->howItIsGoing()->invitation->toHand->caution !== '')
                            <x-design::note>{{ $this->howItIsGoing()->invitation->toHand->caution }}</x-design::note>
                        @endif
                    </x-design::card>
                @else
                    @if ($this->howItIsGoing()->invitation->toHand->handed->joins !== '')
                        <x-design::card>
                            <x-design::strong>{{ __('stacks.invitation.to_join') }}</x-design::strong>
                            <x-design::verbatim>{{ $this->howItIsGoing()->invitation->toHand->handed->joins }}</x-design::verbatim>
                            <x-design::scannable :rows="$this->howItIsGoing()->invitation->toHand->handed->joinCode" :missing="__('stacks.invitation.no_code')" />
                            @if ($this->howItIsGoing()->invitation->toHand->handed->joinCode !== [])
                                <x-design::note>{{ __('stacks.invitation.join_code') }}</x-design::note>
                            @endif
                        </x-design::card>
                    @endif
                    <x-design::card>
                        <x-design::verbatim>{{ $this->howItIsGoing()->invitation->toHand->url }}</x-design::verbatim>
                        @if ($this->howItIsGoing()->invitation->toHand->caution !== '')
                            <x-design::note>{{ $this->howItIsGoing()->invitation->toHand->caution }}</x-design::note>
                        @endif
                        <x-design::scannable :rows="$this->howItIsGoing()->invitation->toHand->handed->code" :missing="__('stacks.invitation.no_code')" />
                        @if ($this->howItIsGoing()->invitation->toHand->handed->code !== [])
                            <x-design::note>{{ __($this->howItIsGoing()->invitation->elsewhere !== null ? 'stacks.invitation.elsewhere.code' : 'stacks.invitation.code') }}</x-design::note>
                        @endif
                    </x-design::card>
                @endif
                @if (($this->howItIsGoing()->invitation->wayIn?->code ?? '') !== '')
                    <x-design::toggle :label="__('stacks.invitation.one_time.go_along')" :on="$this->theCodeGoesAlong" tap="theCodeGoesAlongTurned()" />
                    <x-design::note>{{ __('stacks.invitation.one_time.go_along_is', ['name' => $this->howItIsGoing()->invitation->toHand->name]) }}</x-design::note>
                @endif
                <x-design::action :label="__('stacks.invitation.pass_on')" tap="passOn()" />
                @if ($this->passedOn !== null)
                    <x-design::note>{{ __($this->passedOn) }}</x-design::note>
                @endif
            @endif

            @if ($this->reset === null)
            {{-- Taken back on the way past, with the answer they arrived on. --}}
            <x-design::section :label="__($this->howItIsGoing()->invitation->withdrawnSaid)">
                @forelse ($this->howItIsGoing()->invitation->withdrawn as $withdrawn)
                    <x-design::row :headline="$withdrawn" />
                @empty
                    <x-design::row :headline="__('stacks.invitation.nobody_withdrawn')" />
                @endforelse
            </x-design::section>

            {{-- The other half of what went on the way past: resets that
                 lapsed are switched off rather than removed, so the account
                 and what they watched are still there, and asking them in
                 again switches it back on. Apart from the list above, because
                 one of the two is gone and the other is waiting. --}}
            <x-design::section :label="__($this->howItIsGoing()->invitation->suspendedSaid)">
                @forelse ($this->howItIsGoing()->invitation->suspended as $suspended)
                    <x-design::row :headline="$suspended" />
                @empty
                    <x-design::row :headline="__('stacks.invitation.nobody_switched_off')" />
                @endforelse
            </x-design::section>
            @endif

            <x-design::action :label="__('stacks.invitation.start_again')" tap="startAgain()" tone="tonal" />
        @elseif ($this->answer()->signsIn === null)
            <x-operator::offered-action :label="__('stacks.invitation.what_would_it_grant')" tap="offer()" :offer="$this->offered(AskingThemIn::Invite)" />
        @endif
    @else
        {{-- Asking, or asking after it, met something: said where the answer
             would have been, with the way back. --}}
        <x-operator::what-stood-in-the-way
            :settings-would-not-open="$this->theSettingsWouldNotOpen"
            :went="$this->howItIsGoing()->stands->went"
            :goes="$this->goes()"
        />
    @endif

    {{-- Who is in already: joined, or an invitation still out. Each card
         offers letting them choose a new password, by picking the person and
         nothing else; no password is shown, set or carried here. --}}
    <x-design::heading>{{ __('stacks.invitation.who_is_in') }}</x-design::heading>
    @forelse ($this->answer()->remarks as $remark)
        <x-design::notice>
            <x-design::body>{{ $remark }}</x-design::body>
        </x-design::notice>
    @empty
        {{-- Nothing: the stack remarks nothing about the household. --}}
    @endforelse
    @forelse ($this->answer()->inTheWay as $obstacle)
        <x-design::notice tone="unknown">
            <x-operator::obstacle-in-its-words :obstacle="$obstacle" />
        </x-design::notice>
    @empty
        {{-- Nothing: the stack could read all of the household. --}}
    @endforelse
    @forelse ($this->answer()->members as $member)
        <x-design::card>
            <x-design::strong>{{ $member->name }}</x-design::strong>
            @if ($member->standingSaid !== '')
                <x-design::note>{{ __($member->standingSaid) }}</x-design::note>
            @endif
            <x-operator::how-they-get-in :gets-in="$member->getsIn" />
            @if ($this->member === $member->name)
                @if ($member->getsIn->elsewhere !== null)
                    <x-design::body>{{ __('stacks.invitation.elsewhere.no_reset', $member->getsIn->elsewhere->filling) }}</x-design::body>
                @else
                <x-design::body>{{ __('stacks.invitation.taking_it_off_means', ['name' => $member->name]) }}</x-design::body>
                <x-design::toggle :label="__('stacks.invitation.one_time.ask')" :answers-to="__('stacks.invitation.one_time.ask_for', ['name' => $member->name])" :on="$this->resetGivesACode" tap="resetCodeTurned()" />
                <x-design::note>{{ __('stacks.invitation.one_time.ask_is') }}</x-design::note>
                @endif
                <x-design::toggle :label="__('stacks.invitation.lost.ask')" :answers-to="__('stacks.invitation.lost.ask_for', ['name' => $member->name])" :on="$this->aDeviceIsLost" tap="lostDeviceTurned()" />
                <x-design::note>{{ __('stacks.invitation.lost.ask_is') }}</x-design::note>
                @if ($member->getsIn->elsewhere === null || $this->aDeviceIsLost)
                    <x-operator::offered-action :label="__($member->getsIn->elsewhere === null ? 'stacks.invitation.take_it_off' : 'stacks.invitation.lost.see')" tap="giveANewWayIn()" :offer="$this->offered(AskingThemIn::TakeThePasswordOff)" />
                @endif
                <x-design::action
                    :label="__('stacks.invitation.never_mind')"
                    :answers-to="__('stacks.invitation.never_mind_for', ['name' => $member->name])"
                    tap="neverMind()"
                    tone="tonal"
                />
            @else
                <x-operator::offered-action
                    :label="__('stacks.invitation.would_take_it_off', ['name' => $member->name])"
                    :tap="$this->tapping('wouldGiveANewWayIn', $member->name)"
                    :offer="$this->offered(AskingThemIn::TakeThePasswordOff)"
                    drawn="link"
                />
            @endif
            {{-- Connecting a device of theirs is its own screen, where the
                 code is shown only when it is asked for. --}}
            <x-design::link
                :label="__('stacks.handoff.title')"
                :answers-to="__('stacks.handoff.title_for', ['name' => $member->name])"
                :goes="$this->goes()->connecting($member->name)"
            />
            {{-- Taking them out of the household is its own screen, where
                 what it would cost is read before anything is agreed to. --}}
            <x-design::link
                :label="__('stacks.removal.would_take_them_out', ['name' => $member->name])"
                :goes="$this->goes()->takingOut($member->name)"
            />
        </x-design::card>
    @empty
        <x-design::body>{{ __('stacks.invitation.nobody_in') }}</x-design::body>
    @endforelse

    {{-- Asking again reads who is in, and asks after work still being
         followed. It is not a retry of anything the stack refused, and is
         named for what it does. --}}
    <x-design::action :label="__('stacks.invitation.ask_who_is_in_again')" tap="askAgain()" tone="tonal" />
</x-operator::content>
@else
    <x-operator::what-stopped-the-reading
        :settings-would-not-open="$this->theSettingsWouldNotOpen"
        :went="$this->answer()->went"
        :goes="$this->goes()"
    >
        @if ($this->answer()->signsIn !== null)
            {{-- Who is in could not be read, and where people sign in does
                 not hang on it. --}}
            <x-operator::where-people-sign-in :there="$this->answer()->signsIn" />
        @endif
    </x-operator::what-stopped-the-reading>
@endif

<x-operator::screen-closes :goes="$this->goes()" :here="$this->itsTab()" :marks="$this->marks()" />
