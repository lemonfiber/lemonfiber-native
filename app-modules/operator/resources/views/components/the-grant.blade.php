{{-- One grant: named by the setting and never by a value, with who it is
     granted to and what for, or that it waits for a grant, and ending or
     giving it where the screen offers that. --}}
@if ($grant->waiting)
    <x-design::body>{{ __('stacks.credentials.grants.waiting', ['plugin' => $grant->plugin, 'fills' => $grant->fills]) }}</x-design::body>
@else
    <x-design::body>{{ __('stacks.credentials.grants.granted', ['plugin' => $grant->plugin, 'fills' => $grant->fills]) }}</x-design::body>
@endif
@if ($grant->asks !== '')
    <x-design::note>{{ __('stacks.credentials.grants.asks', ['asks' => $grant->asks]) }}</x-design::note>
@endif
@if ($grant->approved->said !== '')
    <x-design::note>{{ __('stacks.credentials.grants.approved', ['when' => trans_choice($grant->approved->said, $grant->approved->count)]) }}</x-design::note>
@endif
@if ($offer !== null && $grant->waiting)
    <x-operator::offered-action
        :label="__('stacks.credentials.grants.give')"
        :answers-to="__('stacks.credentials.grants.give_it', ['credential' => $grant->credential, 'plugin' => $grant->plugin])"
        :tap="$tapping('give', $grant->which)"
        :offer="$offer"
        tone="tonal"
    />
@elseif ($offer !== null)
    <x-operator::offered-action
        :label="__('stacks.credentials.grants.revoke')"
        :answers-to="__('stacks.credentials.grants.revoke_it', ['credential' => $grant->credential, 'plugin' => $grant->plugin])"
        :tap="$tapping('revoke', $grant->which)"
        :offer="$offer"
        tone="tonal"
    />
@endif
