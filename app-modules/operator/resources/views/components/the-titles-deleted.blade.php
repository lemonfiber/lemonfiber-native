{{-- Each title whose files putting a run back deletes: what it is, who holds
     it, how many files stood for it, and what the stack says became of them. --}}
@forelse ($titles as $title)
    <x-operator::entry>
        <x-operator::emphasis>{{ $title->title }}</x-operator::emphasis>
        <x-operator::note>{{ __('stacks.run_back.files.of', ['unit' => __($title->unitSaid), 'curator' => $title->curator]) }}</x-operator::note>
        <x-operator::said-of-files :files="$title->held" />
        @if ($title->became !== null)
            <x-operator::said-of-files :files="$title->became" />
        @endif
    </x-operator::entry>
@empty
    {{-- No file is deleted, which is the ordinary case. --}}
@endforelse
