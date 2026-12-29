@if ($backups !== null)
    <x-operator::heading>{{ __('uninstall.backups.heading') }}</x-operator::heading>
    <x-design::body>{{ trans_choice('uninstall.backups.stay', $backups->archives, ['figure' => $backups->size->figure, 'unit' => __($backups->size->unit)]) }}</x-design::body>
    <x-design::verbatim>{{ $backups->where }}</x-design::verbatim>
    <x-design::body>{{ __('uninstall.backups.hold_credentials') }}</x-design::body>
    @if ($backups->newest !== '')
        <x-operator::note>{{ __('uninstall.backups.restore') }}</x-operator::note>
        <x-design::verbatim>{{ $backups->newest }}</x-design::verbatim>
    @endif
    <x-operator::note>{{ __('uninstall.backups.for_good') }}</x-operator::note>
    <x-design::verbatim>{{ $backups->byHand }}</x-design::verbatim>
@endif
