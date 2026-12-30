<x-design::card>
    <x-design::strong>{{ $there->said }}</x-design::strong>
    @if ($there->address !== '')
        <x-design::verbatim>{{ $there->address }}</x-design::verbatim>
        <x-design::scannable :rows="$there->code" :missing="__('stacks.invitation.no_code')" />
        @if ($there->code !== [])
            <x-design::note>{{ __('stacks.invitation.sign_in_code') }}</x-design::note>
        @endif
    @endif
</x-design::card>
