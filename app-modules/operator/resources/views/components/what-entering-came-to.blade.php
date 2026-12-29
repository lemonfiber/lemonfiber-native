{{-- What entering a secret came to, drawn once on the screen rather than beside
     the service, which may wait for nothing once the secret is held: the
     secret by its name and whose it is, never its value, whether it is held,
     and what the entry restarted, started, moved or left waiting. Each step
     after it that did not come through goes first, then what the proofs owed
     the services it started came to. --}}
@if ($going->stands->wasAsked())
    @if (! $going->stands->went->cameBack())
        <x-operator::what-stood-in-the-way
            :settings-would-not-open="$settingsWouldNotOpen"
            :went="$going->stands->went"
            :goes="$goes"
        />
    @elseif ($going->stands->isWorking())
        <x-design::standing :said="__('plugins.waiting.entering', ['secret' => $open])" tone="working" />
    @elseif ($going->stands->hasEnded())
        <x-operator::why-it-ended :stands="$going->stands" />
        <x-design::notice tone="unknown">
            <x-design::strong>{{ __('plugins.waiting.entered_no_outcome') }}</x-design::strong>
        </x-design::notice>
    @elseif ($going->refused !== null)
        <x-design::notice>
            <x-design::strong>{{ __('plugins.waiting.entered_refused') }}</x-design::strong>
            <x-operator::refused-in-its-words :refused="$going->refused" />
        </x-design::notice>
    @elseif ($going->entered !== null)
        <x-operator::the-steps-unsettled :steps="$going->entered->unsettled" />
        <x-operator::what-the-proofs-came-to :proofs="$going->entered->proofs" />
        <x-design::notice>
            <x-design::strong>{{ __($going->entered->held ? 'plugins.waiting.entered' : 'plugins.waiting.entered_unheld', ['secret' => $going->entered->secret]) }}</x-design::strong>
        </x-design::notice>
        <x-operator::the-steps-unsettled :steps="$going->entered->unsettled" under />
        <x-design::note>{{ __($going->entered->whose->key, $going->entered->whose->filling) }}</x-design::note>
        @unless ($going->entered->restarts === '')
            <x-design::body>{{ __('plugins.waiting.entered_restarts', ['services' => $going->entered->restarts]) }}</x-design::body>
        @endunless
        @unless ($going->entered->unrestarted === '')
            <x-design::note>{{ __('plugins.settings.unrestarted', ['why' => $going->entered->unrestarted]) }}</x-design::note>
        @endunless
        @unless ($going->entered->starts === '')
            <x-design::body>{{ __('plugins.settings.starts', ['services' => $going->entered->starts]) }}</x-design::body>
        @endunless
        <x-operator::guards-moved :guards="$going->entered->guards" />
        @forelse ($going->entered->waiting as $waiting)
            <x-operator::a-service-waiting :waiting="$waiting" :entering="null" />
        @empty
        @endforelse
    @endif
@endif
