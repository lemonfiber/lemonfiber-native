@if ($signedOut->would !== [])
    <x-design::section :label="__('stacks.invitation.sign_out.would')">
        @foreach ($signedOut->would as $said)
            <x-design::row :headline="$said" />
        @endforeach
    </x-design::section>
@endif
@if ($signedOut->signedOut !== [])
    <x-design::section :label="__('stacks.invitation.sign_out.signed-out')">
        @foreach ($signedOut->signedOut as $said)
            <x-design::row :headline="$said" />
        @endforeach
    </x-design::section>
@endif
@if ($signedOut->stillIn !== [])
    <x-design::section :label="__('stacks.invitation.sign_out.still-signed-in')">
        @foreach ($signedOut->stillIn as $said)
            <x-design::row :headline="$said" />
        @endforeach
    </x-design::section>
@endif
@if ($signedOut->notKnown !== [])
    <x-design::section :label="__('stacks.invitation.sign_out.not-known')">
        @foreach ($signedOut->notKnown as $said)
            <x-design::row :headline="$said" />
        @endforeach
    </x-design::section>
@endif
