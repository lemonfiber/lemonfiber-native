{{-- One grant: named and never by a value, with who it is granted to and
     what for, or that it waits for a grant and, where the credential is the
     operator's own, why it is not handed over, and ending or giving it where
     the screen offers that. --}}
@if ($grant->waiting)
    <x-design::body>{{ __('stacks.credentials.grants.waiting', ['plugin' => $grant->plugin, 'fills' => $grant->fills]) }}</x-design::body>
    @if ($grant->carries->yours)
        <x-design::note>{{ __('stacks.credentials.grants.why_yours', ['plugin' => $grant->plugin]) }}</x-design::note>
    @endif
@elseif ($grant->somehow)
    <x-design::body>{{ __('words.something_else') }}</x-design::body>
@else
    <x-design::body>{{ __('stacks.credentials.grants.granted', ['plugin' => $grant->plugin, 'fills' => $grant->fills]) }}</x-design::body>
@endif
@if ($grant->carries->asks !== null)
    <x-design::note>{{ __($grant->carries->asks->key, $grant->carries->asks->filling) }}</x-design::note>
@endif
@if ($grant->approved->said !== '')
    <x-design::note>{{ __('stacks.credentials.grants.approved', ['when' => trans_choice($grant->approved->said, $grant->approved->count)]) }}</x-design::note>
@endif
@if ($grant->notOffered !== '')
    <x-operator::note>{{ __($grant->notOffered) }}</x-operator::note>
@elseif ($offer !== null && $grant->waiting)
    <x-operator::offered-action
        :label="__('stacks.credentials.grants.give')"
        :answers-to="__('stacks.credentials.grants.give_it', ['credential' => $grant->carries->called, 'plugin' => $grant->plugin])"
        :tap="$tapping('give', $grant->which)"
        :offer="$offer"
        tone="tonal"
    />
@elseif ($offer !== null)
    <x-operator::offered-action
        :label="__('stacks.credentials.grants.revoke')"
        :answers-to="__('stacks.credentials.grants.revoke_it', ['credential' => $grant->carries->called, 'plugin' => $grant->plugin])"
        :tap="$tapping('revoke', $grant->which)"
        :offer="$offer"
        tone="tonal"
    />
@endif
