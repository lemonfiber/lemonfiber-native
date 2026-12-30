@use('Modules\Operator\Internal\AGlossedWord')
@use('Modules\Stacks\Api\AStacksScreen')
<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :words="$this->wordsOnThisScreen(AGlossedWord::Plugin)" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
@if ($this->asking() !== null)
    {{-- Asked before it runs, and the question names the services
         it would change. A screen of its own rather than a line beside the
         row, because a confirmation an operator can tap past without
         reading is the same as no confirmation.

         Every update asks. There is no unconfirmed arm here the way there
         is for a start: there is no update that takes nothing away, and
         which services it takes away is the whole of what this says. --}}
    <x-design::title>{{ __('updates.about_to_take') }}</x-design::title>

    {{-- The count first, because it is the size of the evening, and then the
         names — an operator deciding at eleven at night reads *four services*
         before they read which four. --}}
    @if ($this->wouldChange() > 0)
        <x-design::body>{{ trans_choice('updates.would_change', $this->wouldChange()) }}</x-design::body>

        <x-design::section>
            @forelse ($this->asking()->changing() as $service)
                <x-design::row :headline="$service->named()" />
            @empty
                {{-- Unreachable while the branch above guards it. --}}
                <x-design::row :headline="__('updates.changes_nothing')" />
            @endforelse
        </x-design::section>
    @endif
    @if ($this->wouldMove()->stops !== null)
        {{-- Every service that stops, by name and before the yes, and where
             the household's names go quiet with one of them. --}}
        <x-operator::heading>{{ __('updates.stops.heading') }}</x-operator::heading>
        <x-design::body>{{ __($this->wouldMove()->stops->said) }}</x-design::body>
        <x-design::section>
            @forelse ($this->wouldMove()->stops->services as $service)
                <x-design::row :headline="$service" />
            @empty
                {{-- Unreachable while the branch above guards it. --}}
            @endforelse
        </x-design::section>
        @if ($this->wouldMove()->stops->answering !== '')
            <x-design::notice>
                <x-design::strong>{{ __('updates.stops.the_names', ['service' => $this->wouldMove()->stops->answering]) }}</x-design::strong>
                <x-design::body>{{ __('updates.stops.this_phone') }}</x-design::body>
            </x-design::notice>
        @endif
    @endif

    <x-operator::moves-in-place :moves="$this->wouldMove()->moves" />

    @if ($this->wouldMove()->moves !== [])
        <x-operator::shapes-taken :shapes="$this->shapesOnOffer(true)" :approvable="true" approving="approveTheShape" />
        @if ($this->asksBeyondTheShapes())
            <x-operator::note>{{ __('updates.moves.beyond_the_shapes') }}</x-operator::note>
        @endif
    @endif

    <x-operator::guards-moved :guards="$this->wouldMove()->guards" />

    @if ($this->asking()->cannotBeWhollyUndone())
        {{-- Between the list and the buttons, which is where it has to be:
             an operator who has read what moves tonight and not yet agreed.
             Said against the services it is true of rather than over the
             whole evening — an update can move four services and be undoable
             for three of them, and a warning that covered all four would be
             refused as easily as it would be believed. --}}
        <x-design::notice>
            <x-design::strong>{{ trans_choice('updates.cannot_be_put_back', $this->cannotBePutBack()) }}</x-design::strong>

            @forelse ($this->asking()->cannotBePutBack() as $service)
                <x-design::body>{{ $service->named() }}</x-design::body>
            @empty
                {{-- Unreachable while the branch above guards it, and written
                     anyway for the reason the list above writes its own:
                     removing the guard must not turn a named warning into an
                     unnamed one, which is the shape that warns about nothing
                     in particular. --}}
                <x-design::body>{{ __('updates.cannot_be_put_back_after') }}</x-design::body>
            @endforelse

            <x-design::note>{{ __('updates.cannot_be_put_back_after') }}</x-design::note>
        </x-design::notice>
    @endif

    {{-- Drawn and not usable while the reading drawn is one the phone kept:
         an update is agreed to only against a fresh one. --}}
    @if ($this->comingDown !== null)
        <x-operator::what-a-stop-interrupts :coming-down="$this->comingDown" />
    @endif
    @if ($this->comingDown?->offersWaiting())
        <x-design::action :label="__('health.coming.let_them_finish')" tap="agree('for_the_downloads')" :disabled="$this->answer()->keptAgo !== null" />
        <x-design::action :label="__('health.coming.go_ahead_now')" tap="agree('go_ahead_now')" tone="tonal" :disabled="$this->answer()->keptAgo !== null" />
    @else
        <x-design::action :label="__('health.go_ahead')" tap="agree()" :disabled="$this->answer()->keptAgo !== null" />
    @endif
    @if ($this->answer()->keptAgo !== null)
        <x-design::note>{{ __('connection.usable_once_the_stack_answers', ['ago' => trans_choice($this->answer()->keptAgo->said, $this->answer()->keptAgo->count)]) }}</x-design::note>
    @endif
    <x-design::action :label="__('health.never_mind')" tap="neverMind()" tone="tonal" />
@else
    @if ($this->answer()->keptAgo !== null)
        {{-- What the phone kept, said for what it is: how long ago it was
             read, and above it what stopped the reading asked for now. --}}
        @if (! $this->answer()->askedNow->cameBack())
            <x-operator::what-stood-in-the-way
                :settings-would-not-open="$this->theSettingsWouldNotOpen"
                :went="$this->answer()->askedNow"
                ask-again=""
                :goes="$this->goes()"
            />
        @endif
        <x-design::note>{{ __('health.summary.as_of', ['ago' => trans_choice($this->answer()->keptAgo->said, $this->answer()->keptAgo->count)]) }}</x-design::note>
    @endif

    {{-- The answer, first: whether any service would move onto the version
         its pins name — the stack's own word, not one worked out here from
         two version strings. Where one would, the answer is how many are
         behind, and the version it is on is the one that has newer versions
         of them: its build carries the pins.

         The version is rendered in every state rather than only where
         something is waiting: a screen silent about the version teaches an
         operator to read silence, and silence is also what a screen that
         forgot the field produces. --}}
    @if ($this->answer()->offer !== null)
        @if ($this->answer()->brings->services > 0)
            <x-design::heading>{{ trans_choice('updates.behind', $this->answer()->brings->services) }}</x-design::heading>
            <x-design::note>{{ __('updates.newer_in', ['version' => $this->answer()->running]) }}</x-design::note>
        @else
            {{-- Every service of the stack's own is where its pins name, and
                 a plugin of it is not. --}}
            <x-design::heading>{{ __('updates.pins.updates-available') }}</x-design::heading>
            <x-design::note>{{ __('updates.running_on', ['version' => $this->answer()->running]) }}</x-design::note>
        @endif
    @else
        <x-design::heading>{{ __($this->answer()->pinsSaid) }}</x-design::heading>
        <x-design::note>{{ __('updates.running_on', ['version' => $this->answer()->running]) }}</x-design::note>
        @if ($this->answer()->notOffered !== '')
            <x-design::note>{{ __($this->answer()->notOffered) }}</x-design::note>
        @endif
        {{-- An update the stack named and will not take is said with its
             reason here, since there is no confirmation to say it on. --}}
        <x-operator::moves-in-place :moves="$this->answer()->stays" />
    @endif

    @if ($this->answer()->runningWasWithdrawn)
        {{-- A stack running a release that has since been taken back is
             something the operator has to be told, and the reason no update
             is offered onto the pins that release carries. --}}
        <x-design::notice>
            <x-design::strong>{{ __('updates.running_withdrawn') }}</x-design::strong>
        </x-design::notice>
    @endif

    @if ($this->movedOn !== null)
        {{-- The last update was refused because what it would apply moved
             after the yes: what the stack said, above the update it offers
             now, which is read afresh and asks again. --}}
        <x-design::card>
            <x-operator::refused-in-its-words :refused="$this->movedOn" />
        </x-design::card>
    @endif

    @if ($this->answer()->offer !== null)
        {{-- One offer, for the stack: it moves each service onto the version
             its build pins and brings each plugin to its copy, and the
             confirmation names which. --}}
        <x-design::card>
            @if ($this->answer()->brings->services > 0)
                <x-design::body>{{ trans_choice('updates.would_change', $this->answer()->brings->services) }}</x-design::body>
            @endif
            @if ($this->answer()->brings->updates > 0)
                <x-design::body>{{ trans_choice('updates.plugins.behind', $this->answer()->brings->updates) }}</x-design::body>
            @endif
            @if ($this->answer()->brings->moves > 0)
                <x-design::body>{{ trans_choice('updates.moves.waiting', $this->answer()->brings->moves) }}</x-design::body>
            @endif
            {{-- Drawn whether or not it can be used, so a kept reading never
                 hides what a fresh one would offer; beside it, until then,
                 why it waits and how old the reading is. --}}
            <x-operator::offered-action :label="$this->answer()->brings->bringsPlugins() ? __('updates.take_it') : trans_choice('updates.take_them', $this->answer()->brings->services)" tap="wouldYouLike()" :offer="$this->offered($this->answer()->offer)" :disabled="$this->answer()->keptAgo !== null" />
            @if ($this->answer()->keptAgo !== null)
                <x-design::note>{{ __('connection.usable_once_the_stack_answers', ['ago' => trans_choice($this->answer()->keptAgo->said, $this->answer()->keptAgo->count)]) }}</x-design::note>
            @endif
        </x-design::card>
    @endif

    {{-- The files the operator edited, which the update leaves as they set
         them, with what it would have changed in each. Beside the offer,
         because what an update leaves alone is part of what taking it means. --}}
    <x-operator::edits-kept :edits="$this->answer()->editsKept" />

    @if ($this->answer()->inUse !== null)
        {{-- What the release in use changed. Its build carries the pins, so
             this is the reason an update would move anything — and whether the
             household will notice is what makes it a decision. --}}
        <x-design::card>
            <x-design::strong>{{ __('updates.what_it_changed', ['version' => $this->answer()->inUse->version]) }}</x-design::strong>

            <x-operator::what-a-release-asks :notices="$this->answer()->inUse->notices" />

            @if ($this->answer()->inUse->deliversSaid !== null)
                <x-design::body>{{ $this->answer()->inUse->deliversSaid }}</x-design::body>
            @else
                <x-design::note>{{ __('updates.delivers_unsaid') }}</x-design::note>
            @endif

            <x-design::note>{{ __($this->answer()->inUse->theHouseholdWouldNotice ? 'updates.would_be_noticed' : 'updates.would_not_be_noticed') }}</x-design::note>
        </x-design::card>
    @elseif ($this->answer()->notesWithheld !== null)
        {{-- The record does not describe the running build: notes not written
             yet, or notes out of step with it. Said as that, the way the
             versions screen says it, rather than drawn as what it changed. --}}
        <x-design::card>
            <x-design::strong>{{ __($this->answer()->notesWithheld->said) }}</x-design::strong>
            @if ($this->answer()->notesWithheld->meansSaid !== '')
                <x-design::body>{{ __($this->answer()->notesWithheld->meansSaid) }}</x-design::body>
            @endif
        </x-design::card>
    @endif

    {{-- Every release the stack's record holds, newest first. History up to
         the release running, drawn as history: nothing here is offered, and
         nothing is taken from this list. --}}
    <x-design::heading>{{ __('updates.history') }}</x-design::heading>

    @forelse ($this->answer()->history as $release)
        <x-design::card>
            <x-design::strong>{{ $release->version }}</x-design::strong>

            @if ($release->wasWithdrawn)
                <x-design::note>{{ __('updates.withdrawn') }}</x-design::note>
            @endif

            <x-operator::what-a-release-asks :notices="$release->notices" />

            {{-- Said as the stack said it: this app composes nothing, and a
                 release the stack had nothing to say about says so rather than
                 drawing a blank. --}}
            @if ($release->deliversSaid !== null)
                <x-design::body>{{ $release->deliversSaid }}</x-design::body>
            @else
                <x-design::note>{{ __('updates.delivers_unsaid') }}</x-design::note>
            @endif

            <x-design::note>{{ __($release->theHouseholdWouldNotice ? 'updates.would_be_noticed' : 'updates.would_not_be_noticed') }}</x-design::note>
        </x-design::card>
    @empty
        <x-design::body>{{ __('updates.no_history') }}</x-design::body>
    @endforelse

    {{-- What became of the update taken here, per service, below what is
         waiting. Drawn off the update's own report, never off the reading
         above: a plain reading does not carry how each service took an
         update, so a section drawn off it would always say none was
         taken. --}}
    <x-design::heading>{{ __('updates.last_update') }}</x-design::heading>

    @if (! $this->lastUpdate()->stands->went->cameBack())
        {{-- Asking again is the column's own, below. Where the reading asked
             for now did not come back either, what stands in the way is said
             once, above, with its remedy, rather than twice. --}}
        @if ($this->answer()->askedNow->cameBack())
            <x-operator::what-stood-in-the-way
                :settings-would-not-open="$this->theSettingsWouldNotOpen"
                :went="$this->lastUpdate()->stands->went"
                ask-again=""
                :goes="$this->goes()"
            />
        @endif
        <x-operator::try-again :went="$this->lastUpdate()->stands->went" tap="tryAgain()" />
    @elseif ($this->lastUpdate()->stands->isWorking())
        <x-design::standing
            :said="__('updates.still_updating')"
            tone="working"
        />
        <x-operator::following-a-job :said="$this->whatItSays()" />
    @elseif ($this->lastUpdate()->stands->hasEnded())
        <x-operator::why-it-ended :stands="$this->lastUpdate()->stands" />
        {{-- Not a failure: it may well have worked, and the reading above
             is where to look. --}}
        <x-design::notice tone="unknown">
            <x-design::strong>{{ __('updates.no_outcome') }}</x-design::strong>
            <x-design::body>{{ __('updates.no_outcome_action') }}</x-design::body>
        </x-design::notice>
    @elseif ($this->lastUpdate()->took === null)
        <x-design::body>{{ __('updates.nothing_applied') }}</x-design::body>
    @else
        @if ($this->lastUpdate()->took->halted !== '')
            {{-- Ahead of what each service came to: every one of them can have
                 been updated while the stack is still down. --}}
            <x-design::notice tone="trouble">
                <x-design::strong>{{ __('updates.halted') }}</x-design::strong>
                <x-design::body>{{ $this->lastUpdate()->took->halted }}</x-design::body>
            </x-design::notice>
        @endif
        <x-operator::the-steps-unsettled :steps="$this->lastUpdate()->took->unsettled" />
        {{-- What it came to for each service it started for the first time,
             before the rest of what it came to. --}}
        <x-operator::what-the-proofs-came-to :proofs="$this->lastUpdate()->took->proofs" />
        @if ($this->lastUpdate()->took->didNotArrive > 0)
            <x-design::notice tone="trouble">
                <x-design::strong>{{ trans_choice('updates.did_not_arrive', $this->lastUpdate()->took->didNotArrive) }}</x-design::strong>
            </x-design::notice>
        @endif

        @if ($this->lastUpdate()->took->anythingUnanswered)
            {{-- Apart from the line above, and not a louder version of it. A
                 service that would not come back up is something to fix; one
                 that started and never answered is something the stack does
                 not know about, and sends somebody to a different place. --}}
            <x-design::body>{{ __('updates.unanswered') }}</x-design::body>
        @endif

        <x-operator::moves-in-place :moves="$this->lastUpdate()->took->moved" />
        <x-operator::shapes-unapproved :shapes="$this->shapesUnapproved()" />

        <x-operator::guards-moved :guards="$this->lastUpdate()->took->guards" />

        @forelse ($this->lastUpdate()->took->stillDown as $down)
            <x-operator::entry>
                @if ($loop->first)
                    <x-design::heading>{{ __('updates.still_down.heading') }}</x-design::heading>
                    <x-operator::note>{{ __('updates.still_down.why') }}</x-operator::note>
                @endif
                <x-design::body>{{ $down->service }}</x-design::body>
                <x-operator::note>{{ $down->because }}</x-operator::note>
            </x-operator::entry>
        @empty
            {{-- Everything it stopped for the backup started again. --}}
        @endforelse

        @forelse ($this->lastUpdate()->took->stoppedAgain as $service)
            <x-operator::entry>
                @if ($loop->first)
                    <x-design::heading>{{ __('updates.stopped_again.heading') }}</x-design::heading>
                    <x-operator::note>{{ __('updates.stopped_again.why') }}</x-operator::note>
                @endif
                <x-design::body>{{ $service }}</x-design::body>
            </x-operator::entry>
        @empty
            {{-- Everything it started ran before the update. --}}
        @endforelse

        <x-operator::the-steps-unsettled :steps="$this->lastUpdate()->took->unsettled" under />

        @forelse ($this->lastUpdate()->took->applied as $took)
            <x-design::card>
                <x-design::strong>{{ $took->service }}</x-design::strong>

                {{-- Which of the four, on the row. Flattened into
                     *failed*, the three ways of not arriving send an operator
                     to look in the wrong place. --}}
                <x-design::body>{{ __($took->endingSaid) }}</x-design::body>

                {{-- Which way back, named, on every service the update moved,
                     whether it arrived or not: each one can be undone. A
                     rollback and a restore are not one offer, and the app says
                     the one the stack named rather than the word they have in
                     common. --}}
                <x-design::note>{{ __($took->undoSaid) }}</x-design::note>

                @if ($took->undoCarriesTheDataWithIt)
                    {{-- The difference worth knowing before agreeing: a
                         restore undoes more than the update did. --}}
                    <x-design::note>{{ __('updates.undo_carries_data') }}</x-design::note>
                @endif

                @if ($took->undoNotOffered !== '')
                    <x-design::note>{{ __($took->undoNotOffered) }}</x-design::note>
                @endif
            </x-design::card>
        @empty
            @if (! $this->lastUpdate()->took->broughtAPlugin && $this->lastUpdate()->took->halted === '')
                <x-design::body>{{ __('updates.touched_nothing') }}</x-design::body>
            @endif
        @endforelse
    @endif

    {{-- Offered whether or not the reading came back: somebody watching a
         stuck download or an update land is looking at a screen they want to
         ask again, and a screen that can only be refreshed by leaving it and
         coming back is one they cannot reason about.

         Last, under what it is about, for the health screen's reason: somebody
         who has just changed something scrolls to the end of what they were
         reading, and that is where they want to ask whether it took. Tonal,
         because taking an update is the screen's one way forward. --}}
    <x-design::action :label="__('health.ask_again')" tap="askAgain()" tone="tonal" />
@endif
</x-operator::content>
@else
    <x-operator::what-stopped-the-reading
        :settings-would-not-open="$this->theSettingsWouldNotOpen"
        :went="$this->answer()->went"
        :goes="$this->goes()"
    />
@endif

<x-operator::screen-closes :goes="$this->goes()" :here="$this->itsTab()" :marks="$this->marks()" />
