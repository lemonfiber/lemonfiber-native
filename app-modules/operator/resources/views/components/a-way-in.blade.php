@if ($in->app !== null)
    <x-design::card>
        <x-design::strong>{{ __('stacks.invitation.to_join') }}</x-design::strong>
        <x-design::scannable :rows="$in->app->code" :missing="__('stacks.invitation.no_code')" />
        @if ($in->app->code !== [])
            <x-design::note>{{ __('stacks.invitation.join_code') }}</x-design::note>
        @endif
        <x-design::verbatim>{{ $in->app->url }}</x-design::verbatim>
    </x-design::card>
@endif
@if ($in->web !== null)
    <x-design::card>
        <x-design::strong>{{ __('stacks.invitation.page.heading') }}</x-design::strong>
        <x-design::scannable :rows="$in->web->code" :missing="__('stacks.invitation.no_code')" />
        @if ($in->web->code !== [])
            <x-design::note>{{ __('stacks.invitation.page.scan') }}</x-design::note>
        @endif
        <x-design::verbatim>{{ $in->web->url }}</x-design::verbatim>
        <x-design::body>{{ __('stacks.invitation.page.until', ['until' => trans_choice($in->until->said, $in->until->count)]) }}</x-design::body>
        <x-design::note>{{ __($in->typingSaid) }}</x-design::note>
    </x-design::card>
@endif
@if ($in->code !== '')
    <x-design::card>
        <x-design::strong>{{ __('stacks.invitation.one_time.heading') }}</x-design::strong>
        <x-design::verbatim>{{ $in->code }}</x-design::verbatim>
        <x-design::note>{{ __('stacks.invitation.one_time.shown_once') }}</x-design::note>
    </x-design::card>
@endif
