<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\WherePeopleSignInAsShown;

use function view;

/**
 * Where people make their account, in the stack's words, with the address as text and as a code where it said one.
 */
final class WherePeopleSignIn extends Component
{
    /** @param WherePeopleSignInAsShown $there what the stack said of it */
    public function __construct(public readonly WherePeopleSignInAsShown $there) {}

    public function render(): View
    {
        return view('operator::components.where-people-sign-in');
    }
}
