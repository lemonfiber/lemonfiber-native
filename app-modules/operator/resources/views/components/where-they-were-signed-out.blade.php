@if ($signedOut->would !== [])
    <x-design::section :label="__('stacks.invitation.sign_out.would')">
        @forelse ($signedOut->would as $said)
            <x-design::row :headline="$said" />
        @empty
            {{-- Nothing: the section is drawn only where there is a place in it. --}}
        @endforelse
    </x-design::section>
@endif
@if ($signedOut->signedOut !== [])
    <x-design::section :label="__('stacks.invitation.sign_out.signed-out')">
        @forelse ($signedOut->signedOut as $said)
            <x-design::row :headline="$said" />
        @empty
            {{-- Nothing: the section is drawn only where there is a place in it. --}}
        @endforelse
    </x-design::section>
@endif
@if ($signedOut->stillIn !== [])
    <x-design::section :label="__('stacks.invitation.sign_out.still-signed-in')">
        @forelse ($signedOut->stillIn as $said)
            <x-design::row :headline="$said" />
        @empty
            {{-- Nothing: the section is drawn only where there is a place in it. --}}
        @endforelse
    </x-design::section>
@endif
@if ($signedOut->notKnown !== [])
    <x-design::section :label="__('stacks.invitation.sign_out.not-known')">
        @forelse ($signedOut->notKnown as $said)
            <x-design::row :headline="$said" />
        @empty
            {{-- Nothing: the section is drawn only where there is a place in it. --}}
        @endforelse
    </x-design::section>
@endif
