@use('Modules\Stacks\Api\AStacksScreen')
<x-wayfinding::stack-opens :back="$this->hasAWayBack()" :title="$this->stack()->name()->shown()" :stacks="$this->stacksToChooseFrom()" :choosing="$this->choosingAStack" :signed-in="$this->maySignOut()" />

@if ($this->answer()->went->cameBack())
<x-operator::content>
    <x-operator::heading>{{ __('stacks.guard.heading') }}</x-operator::heading>

    {{-- Said before the guard starts and for as long as it runs: it lives
         while this screen asks, and it is not hosted. The way to one that
         outlives the screen is the hosting screen, named here and kept apart. --}}
    <x-design::body>{{ __('stacks.guard.lives_while_asked') }}</x-design::body>
    <x-operator::note>{{ __('stacks.guard.not_hosted') }}</x-operator::note>
    <x-operator::quiet-action :label="__('stacks.guard.to_host_one')" :goes="$this->goes()->to(AStacksScreen::Hosting)" />

@if ($this->asking !== null)
    {{-- Asked before it starts, naming the forms it would stop. --}}
    <x-operator::emphasis>{{ __('stacks.guard.about_to', ['forms' => $this->choosing()->named]) }}</x-operator::emphasis>
    <x-design::body>{{ __('stacks.guard.would_do') }}</x-design::body>
    <x-operator::note>{{ __('stacks.guard.not_said_before') }}</x-operator::note>

    <x-operator::offered-action :label="__('health.go_ahead')" tap="agree()" :offer="$this->offered($this->asking)" />
    <x-operator::quiet-action :label="__('health.never_mind')" tap="neverMind()" />
@endif

@if ($this->asking === null && $this->lastGuard()->stands->wasAsked())
    @if ($this->lastGuard()->stands->went->cameBack())
        @if ($this->lastGuard()->guarding !== null)
            <x-operator::emphasis>{{ __('stacks.guard.guarding', ['forms' => $this->lastGuard()->guarding]) }}</x-operator::emphasis>
            <x-operator::following-a-job :said="$this->whatItSays()" />
        @endif

        @if ($this->lastGuard()->ended !== null)
            {{-- How it ended, each of the four in words of its own. --}}
            <x-operator::emphasis>{{ __($this->lastGuard()->ended->said) }}</x-operator::emphasis>

            @if ($this->lastGuard()->ended->why !== null && $this->lastGuard()->ended->why !== '')
                {{-- The stack's own words for why. --}}
                <x-design::body>{{ $this->lastGuard()->ended->why }}</x-design::body>
            @endif

            @if ($this->lastGuard()->ended->refused !== null)
                <x-operator::refused-in-its-words :refused="$this->lastGuard()->ended->refused" />
            @endif

            @if ($this->lastGuard()->ended->stopped !== null)
                {{-- Whether stopping the forms worked, which a guard that could
                     not stop them never reads as having done. --}}
                <x-design::body>{{ __($this->lastGuard()->ended->stopped->said) }}</x-design::body>
                @forelse ($this->lastGuard()->ended->stopped->forms as $form)
                    <x-operator::note>{{ $form }}</x-operator::note>
                @empty
                    <x-operator::note>{{ __('stacks.guard.named_no_forms') }}</x-operator::note>
                @endforelse
                @if ($this->lastGuard()->ended->stopped->services !== '')
                    <x-design::body>{{ __('stacks.guard.stopped_services', ['services' => $this->lastGuard()->ended->stopped->services]) }}</x-design::body>
                @endif
                @forelse ($this->lastGuard()->ended->stopped->unstopped as $service => $why)
                    <x-design::body>{{ __('stacks.guard.could_not_stop', ['service' => $service, 'why' => $why]) }}</x-design::body>
                @empty
                    {{-- Nothing: the stack names none it could not stop. --}}
                @endforelse
                {{-- Outside the forms, so the guard left it: said with the
                     command that stops it, which is run at the machine. --}}
                @forelse ($this->lastGuard()->ended->stopped->outside as $service => $command)
                    <x-design::body>{{ __('stacks.guard.left_outside', ['service' => $service]) }}</x-design::body>
                    <x-design::verbatim>{{ $command }}</x-design::verbatim>
                @empty
                    {{-- Nothing: the stack names none outside the forms. --}}
                @endforelse
            @endif

            <x-operator::action :label="__('stacks.guard.start_over')" tap="startOver()" />
        @endif
    @else
        <x-operator::what-stood-in-the-way
            :settings-would-not-open="$this->theSettingsWouldNotOpen"
            :went="$this->lastGuard()->stands->went"
            :goes="$this->goes()"
        />
    @endif

    <x-operator::quiet-action :label="__('health.ask_again')" tap="askAgain()" />
@endif

@if ($this->asking === null && ! $this->lastGuard()->stands->wasAsked())
    {{-- Before any guard: what one does, in this app's words, and the forms
         the stack declares, each named or left out on a tap. --}}
    <x-design::body>{{ __('stacks.guard.would_do') }}</x-design::body>
    <x-operator::note>{{ __('stacks.guard.not_said_before') }}</x-operator::note>

    <x-operator::the-forms-to-guard :forms="$this->choosing()->forms" choosing="choose" />

    @if ($this->choosing()->canStart)
        <x-operator::offered-action :label="__('stacks.guard.start')" tap="wouldGuard()" :offer="$this->offered($this->theGuardNamed())" />
    @endif

    <x-operator::quiet-action :label="__('health.ask_again')" tap="askAgain()" />
@endif
</x-operator::content>
@else
    {{-- The forms could not be listed, so no guard is offered: a stack that
         cannot say what it declares is not one to name forms for. --}}
    <x-operator::what-stopped-the-reading
        :settings-would-not-open="$this->theSettingsWouldNotOpen"
        :went="$this->answer()->went"
        :goes="$this->goes()"
    />
@endif

<x-operator::screen-closes :goes="$this->goes()" :here="$this->itsTab()" :marks="$this->marks()" />
