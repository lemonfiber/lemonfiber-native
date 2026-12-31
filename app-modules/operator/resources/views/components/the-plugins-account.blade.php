@use('Modules\Stacks\Api\AStacksScreen')
{{-- An install's account: the plugin, every change and proof, every setting
     it overrides and capability it contests, and every recipe in full, each
     value it would send elsewhere with its own switch while it can be agreed
     to. After the yes, what the stack's checks made of it, and what went back
     where it did not hold. Drawn the same for an install and for the new
     version an update brings. --}}
    <x-operator::the-plugin :plugin="$install->plugin" />

    <x-operator::heading>{{ __('plugins.changes') }}</x-operator::heading>
    @forelse ($install->changes as $change)
        <x-operator::entry>
            <x-design::body>{{ $change->path }}</x-design::body>
            <x-operator::note>{{ __($change->putsSaid) }}</x-operator::note>
            @forelse ($change->placeholders as $placeholder)
                <x-operator::note>{{ __('plugins.placeholder', ['secret' => $placeholder->secret, 'form' => __($placeholder->formSaid)]) }}</x-operator::note>
            @empty
                {{-- Only a starting file names a secret. --}}
            @endforelse
        </x-operator::entry>
    @empty
        <x-operator::note>{{ __('plugins.no_changes') }}</x-operator::note>
    @endforelse

    <x-operator::the-proofs :proofs="$install->proofs" />

    <x-operator::heading>{{ __('plugins.overrides') }}</x-operator::heading>
    @forelse ($install->overrides as $override)
        <x-operator::entry>
            <x-operator::emphasis>{{ $override->target }}</x-operator::emphasis>
            <x-design::body>{{ $override->because }}</x-design::body>
        </x-operator::entry>
    @empty
        <x-operator::note>{{ __('plugins.no_overrides') }}</x-operator::note>
    @endforelse

    @if ($install->putBack === null)
        {{-- Which service does what once it is installed: what it leaves with
             nothing chosen, then what another service goes on doing. Choosing
             is the Connections screen's, so each row leads there. An install
             that was put back changed neither. --}}
        <x-operator::heading>{{ __('plugins.contests') }}</x-operator::heading>
        @forelse ($install->contests as $contest)
            <x-operator::entry>
                <x-operator::emphasis>{{ $contest->capability }}</x-operator::emphasis>
                @if ($contest->by !== '')
                    <x-operator::note>{{ __('plugins.asked_by', ['by' => $contest->by]) }}</x-operator::note>
                @endif
                @if ($contest->fares !== null)
                    <x-design::body>{{ __($contest->fares->key, $contest->fares->filling) }}</x-design::body>
                @endif
                @if ($contest->reachesNothing)
                    <x-design::body>{{ __('plugins.reaches_nothing', ['by' => $contest->by]) }}</x-design::body>
                @endif
                @forelse ($contest->claimants as $claimant)
                    <x-design::body>{{ __('plugins.claimant', ['claimant' => $claimant]) }}</x-design::body>
                @empty
                    <x-operator::note>{{ __('plugins.no_claimants') }}</x-operator::note>
                @endforelse
                <x-operator::quiet-action :label="__('plugins.where_to_choose')" :answers-to="__('plugins.where_to_choose_for', ['capability' => $contest->capability])" :goes="$goes->to(AStacksScreen::Wiring)" />
            </x-operator::entry>
        @empty
            <x-operator::note>{{ __('plugins.no_contests') }}</x-operator::note>
        @endforelse

        <x-operator::heading>{{ __('plugins.still_filled') }}</x-operator::heading>
        @forelse ($install->stillFilled as $filled)
            <x-operator::entry>
                <x-operator::emphasis>{{ $filled->capability }}</x-operator::emphasis>
                <x-design::body>{{ __($filled->said->key, $filled->said->filling) }}</x-design::body>
                @if ($filled->runs !== null)
                    <x-design::body>{{ __($filled->runs->key, $filled->runs->filling) }}</x-design::body>
                @endif
                <x-operator::quiet-action :label="__('plugins.where_to_choose')" :answers-to="__('plugins.where_to_choose_for', ['capability' => $filled->capability])" :goes="$goes->to(AStacksScreen::Wiring)" />
            </x-operator::entry>
        @empty
            <x-operator::note>{{ __('plugins.none_still_filled') }}</x-operator::note>
        @endforelse
    @endif

    <x-operator::shapes-taken :shapes="$install->taking" :approvable="$install->agreeable" approving="approve" />

    {{-- Every adapter that would be handed the whole configuration directory
         of the service it fronts, and so write that service's own files. It
         asks no approval of its own, and is named so it is never a surprise. --}}
    <x-operator::heading>{{ __('plugins.sharing') }}</x-operator::heading>
    @forelse ($install->sharing as $written)
        <x-operator::entry>
            <x-operator::emphasis>{{ __('plugins.writes_files_of', ['adapter' => $written->adapter, 'upstream' => $written->upstream]) }}</x-operator::emphasis>
            <x-operator::note>{{ __('plugins.writes_files_at', ['upstream' => $written->upstream, 'at' => $written->at]) }}</x-operator::note>
        </x-operator::entry>
    @empty
        <x-operator::note>{{ __('plugins.no_sharing') }}</x-operator::note>
    @endforelse

    {{-- Every credential it would be handed, another service's or the
         operator's own, named and never by its value, each with its own switch
         apart from the offer: the yes to the install hands over none of them. --}}
    <x-operator::heading>{{ __('plugins.granting.heading') }}</x-operator::heading>
    @forelse ($install->granting as $asked)
        <x-operator::entry>
            <x-operator::emphasis>{{ __($asked->carries->said->key, $asked->carries->said->filling) }}</x-operator::emphasis>
            <x-design::body>{{ __('plugins.granting.for', ['fills' => $asked->fills]) }}</x-design::body>
            @if ($asked->carries->asks !== null)
                <x-operator::note>{{ __($asked->carries->asks->key, $asked->carries->asks->filling) }}</x-operator::note>
            @endif
            @if ($asked->switch !== null && $install->agreeable)
                <x-design::toggle :label="__($asked->carries->yours ? 'plugins.granting.approve_yours' : 'plugins.granting.approve', ['credential' => $asked->carries->called, 'plugin' => $install->plugin->name])" :on="$asked->switch->on" :tap="$tapping('approve', $asked->switch->place)" />
            @elseif ($asked->notOffered !== '' && $install->isAReading)
                <x-operator::note>{{ __($asked->notOffered) }}</x-operator::note>
            @endif
        </x-operator::entry>
    @empty
        <x-operator::note>{{ __('plugins.granting.none') }}</x-operator::note>
    @endforelse
    @unless ($install->granting === [])
        <x-operator::note>{{ __('plugins.granting.each') }}</x-operator::note>
    @endunless
    @unless ($install->ended === [])
        <x-operator::heading>{{ __('plugins.granting.ended') }}</x-operator::heading>
        <x-operator::the-grants-ended :ended="$install->ended" />
    @endunless

    <x-operator::heading>{{ __('plugins.waiting.once_installed') }}</x-operator::heading>
    @forelse ($install->waiting as $waiting)
        <x-operator::a-service-waiting :waiting="$waiting" :entering="$install->isAReading ? null : $entering" />
    @empty
        <x-operator::note>{{ __('plugins.waiting.none_once_installed') }}</x-operator::note>
    @endforelse

    {{-- Every recipe as its steps in order, and every value it would carry
         elsewhere as its own line with its own switch. --}}
    <x-operator::heading>{{ __('plugins.recipes') }}</x-operator::heading>
    @forelse ($install->plugin->recipes as $recipe)
        <x-operator::the-recipe :recipe="$recipe" :agreeable="$install->agreeable" />
    @empty
        <x-operator::note>{{ __('plugins.no_recipes') }}</x-operator::note>
    @endforelse

    @if (! $install->isAReading)
        {{-- What the stack's own checks made of it, which is half of what makes
             an install one. Unsettled is said and never read as broken. --}}
        @if ($install->checked)
            <x-operator::heading>{{ __('plugins.broke') }}</x-operator::heading>
            @forelse ($install->broke as $check)
                <x-design::body>{{ $check }}</x-design::body>
            @empty
                <x-operator::note>{{ __('plugins.broke_nothing') }}</x-operator::note>
            @endforelse
            <x-operator::heading>{{ __('plugins.unsettled') }}</x-operator::heading>
            @forelse ($install->unsettled as $check)
                <x-design::body>{{ $check }}</x-design::body>
            @empty
                <x-operator::note>{{ __('plugins.all_settled') }}</x-operator::note>
            @endforelse
        @else
            <x-operator::note>{{ __('plugins.not_checked') }}</x-operator::note>
        @endif

        @unless ($install->secured === '')
            <x-operator::note>{{ __('plugins.secured', ['secured' => $install->secured]) }}</x-operator::note>
        @endunless

        @if ($install->putBack !== null)
            {{-- What went back and what did not, each with its reason. --}}
            <x-operator::heading>{{ __('plugins.what_went_back') }}</x-operator::heading>
            <x-operator::what-going-back-came-to :report="$install->putBack" />
        @endif
    @endif
