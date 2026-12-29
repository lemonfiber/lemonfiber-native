<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Design\Api\WritesItsTaps;
use Modules\Operator\Internal\ViewModels\AFormToGuardAsShown;

use function view;

/**
 * Which forms a guard watches over, each named or left out on a tap.
 */
final class TheFormsToGuard extends Component
{
    use WritesItsTaps;

    /**
     * @param list<AFormToGuardAsShown> $forms    every form the stack declares
     * @param string                    $choosing the screen's method a tap calls with the form's name
     */
    public function __construct(public readonly array $forms, public readonly string $choosing) {}

    public function render(): View
    {
        return view('operator::components.the-forms-to-guard');
    }
}
