<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Design\Api\WritesItsTaps;
use Modules\Operator\Internal\ViewModels\AnOffer;
use Modules\Operator\Internal\ViewModels\AServiceWaitingAsShown;
use Modules\Operator\Internal\ViewModels\EnteringASecretAsShown;

use function view;

/** A service the stack holds back, and everything it waits for, with a field for a secret it waits for where the screen offers entering one. */
final class AServiceWaiting extends Component
{
    use WritesItsTaps;

    /** What entering a secret is offered as, asked of the stack, where the screen offers entering one. */
    public readonly ?AnOffer $offerToEnter;

    /**
     * @param AServiceWaitingAsShown      $waiting  the service, as the presenter flattened it
     * @param EnteringASecretAsShown|null $entering entering a secret as the screen offers it, or null where it does not
     */
    public function __construct(
        public readonly AServiceWaitingAsShown $waiting,
        public readonly ?EnteringASecretAsShown $entering,
    ) {
        $this->offerToEnter = $entering?->offer;
    }

    public function render(): View
    {
        return view('operator::components.a-service-waiting');
    }
}
