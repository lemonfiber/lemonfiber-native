{{-- A stack's refusal, in its words: the sentence, what it means, what it
     named, and every way out it gives, the likeliest first, each
     with where to look or the command that does it. What it names can be a file on the
     machine, and the screen that asked is the only place it is drawn. The
     screen says around it what the refusal was of and where to go next. --}}
@if ($refused->said !== '')
    <x-operator::emphasis>{{ $refused->said }}</x-operator::emphasis>
@else
    {{-- It answered with nothing this app can show: that it refused, and the
         code it refused with, never that it did not answer. --}}
    <x-operator::emphasis>{{ __('connection.stack_refused') }}</x-operator::emphasis>
    <x-design::body>{{ __('connection.stack_refused_action') }}</x-design::body>
    @if ($refused->code !== '')
        <x-operator::note>{{ __('stacks.refusal.code', ['code' => $refused->code]) }}</x-operator::note>
    @endif
@endif

@if ($refused->meaning !== '')
    <x-design::body>{{ $refused->meaning }}</x-design::body>
@endif

@if ($refused->named !== '')
    <x-design::body>{{ __('stacks.refusal.named', ['named' => $refused->named]) }}</x-design::body>
@endif

@forelse ($refused->remedies as $remedy)
    <x-design::body>{{ $loop->first ? __('stacks.refusal.remedy', ['remedy' => $remedy->action()]) : __('stacks.refusal.or', ['remedy' => $remedy->action()]) }}</x-design::body>
    @if ($remedy->detail() !== '')
        <x-design::verbatim>{{ $remedy->detail() }}</x-design::verbatim>
    @endif
@empty
    {{-- The stack gave no way out. --}}
@endforelse
