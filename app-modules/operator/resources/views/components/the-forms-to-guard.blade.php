{{-- The forms the stack declares, each named for a guard or left out on a
     tap. --}}
<x-operator::emphasis>{{ __('stacks.guard.which_forms') }}</x-operator::emphasis>

@forelse ($forms as $form)
    @if ($form->isNamed)
        <x-operator::action
            :label="__('stacks.guard.named', ['form' => $form->name])"
            :answers-to="__('stacks.guard.leave_out', ['form' => $form->name])"
            :tap="$tapping($choosing, $form->name)"
        />
    @endif
    @if (! $form->isNamed)
        <x-operator::quiet-action :label="__('stacks.guard.name', ['form' => $form->name])" :tap="$tapping($choosing, $form->name)" />
    @endif
@empty
    <x-operator::note>{{ __('stacks.guard.no_forms') }}</x-operator::note>
@endforelse
