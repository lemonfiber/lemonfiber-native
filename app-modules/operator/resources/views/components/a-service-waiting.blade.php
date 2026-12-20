{{-- A service the stack holds back, and everything it waits for, never by value,
     each setting with what it is for where the stack says. Where the screen
     offers entering, a secret it waits for is entered here, in a field that
     never shows what is typed; `$entering` is null wherever it is not offered. --}}
<x-design::strong>{{ __('plugins.waiting.held_back', ['service' => $waiting->service]) }}</x-design::strong>
@forelse ($waiting->wants as $want)
    <x-design::note>{{ __($want->said->key, $want->said->filling) }}</x-design::note>
    @unless ($want->description === '')
        <x-design::note>{{ $want->description }}</x-design::note>
    @endunless
    @if ($entering !== null && $want->secret !== '')
        @if ($entering->open === $want->secret)
            <native:outlined-text-input
                native:model="secretTyped"
                label="{{ __('plugins.waiting.secret_value', ['secret' => $want->secret]) }}"
                content-type="password"
                keyboard="password"
                secure
            />
            <x-design::note>{{ __('plugins.waiting.secret_unseen') }}</x-design::note>
            <x-design::note>{{ __('plugins.waiting.secret_unbounded') }}</x-design::note>
            <x-design::action
                :label="__('plugins.waiting.enter')"
                :answers-to="__('plugins.waiting.enter_secret_on', ['service' => $waiting->service, 'secret' => $want->secret])"
                :disabled="$entering->running"
                tap="enterTheSecret()"
            />
            <x-design::action
                :label="__('plugins.waiting.leave_secret')"
                :answers-to="__('plugins.waiting.leave_secret_on', ['secret' => $want->secret])"
                tap="leaveTheSecret()"
                tone="tonal"
            />
        @elseif (! $entering->running)
            <x-operator::offered-action
                :label="__('plugins.waiting.enter_secret', ['secret' => $want->secret])"
                :answers-to="__('plugins.waiting.enter_secret_on', ['service' => $waiting->service, 'secret' => $want->secret])"
                :tap="$tapping('openTheSecret', $want->secret)"
                :offer="$offerToEnter"
                tone="tonal"
            />
        @endif
    @endif
@empty
    <x-design::note>{{ __('plugins.waiting.nothing_said') }}</x-design::note>
@endforelse
