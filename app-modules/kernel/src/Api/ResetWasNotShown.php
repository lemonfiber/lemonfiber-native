<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use LogicException;

/** A yes to a reset for a lost device was made without the rehearsal it answers. */
final class ResetWasNotShown extends LogicException
{
    public static function forALostDevice(): self
    {
        return new self('A reset for a lost device was agreed to without the rehearsal that says where it signs them out.');
    }

    public static function forNoLostDevice(): self
    {
        return new self('A refused reset was gone ahead with for no lost device, where a refusal leaves nothing to do.');
    }

    public static function becauseItWasCarriedOut(): self
    {
        return new self('A reset was agreed to after an answer that was already carried out, which nobody can say yes to again.');
    }

    public static function forSomebodyElse(): self
    {
        return new self('A reset was agreed to after a rehearsal for somebody else.');
    }
}
