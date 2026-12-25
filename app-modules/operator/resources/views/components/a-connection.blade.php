{{-- One connection the stack reported, in its own state: what it connects,
     how it turned out, the stack's or the service's own words as they came,
     what a restart left as it was, both values where they differ, the grant
     it waits for, and what it breaks with what would put it right. --}}
<x-design::strong>{{ $connection->connection }}</x-design::strong>
<x-design::body>{{ __($connection->stateSaid) }}</x-design::body>
@if ($connection->said !== '')
    <x-design::body>{{ $connection->said }}</x-design::body>
@endif
@if ($connection->left !== '')
    <x-design::note>{{ __('stacks.wiring.left', ['left' => $connection->left]) }}</x-design::note>
@endif
@if ($connection->yours !== '')
    <x-design::note>{{ __('stacks.wiring.yours', ['value' => $connection->yours]) }}</x-design::note>
@endif
@if ($connection->ours !== '')
    <x-design::note>{{ __('stacks.wiring.ours', ['value' => $connection->ours]) }}</x-design::note>
@endif
@if ($connection->credential !== '')
    <x-design::note>{{ __('stacks.wiring.waits_for', ['credential' => $connection->credential]) }}</x-design::note>
    <x-design::note>{{ __('stacks.wiring.cure', ['cure' => $connection->cure]) }}</x-design::note>
@endif
@if ($connection->breakage !== '')
    <x-design::strong>{{ __('stacks.wiring.breaks', ['breakage' => $connection->breakage]) }}</x-design::strong>
    <x-design::body>{{ __('stacks.wiring.remedy', ['remediation' => $connection->remediation]) }}</x-design::body>
@endif
