{{-- Ending a grant stops handing the credential over; a copy the plugin kept
     is taken back only by rotating it at the terminal. --}}
@if ($leaves->mayStillHold)
    <x-design::note>{{ __('stacks.credentials.ended.held') }}</x-design::note>
    @if ($leaves->rotate !== '')
        <x-design::note>{{ __('stacks.credentials.ended.rotate', ['command' => $leaves->rotate]) }}</x-design::note>
    @endif
@endif
