<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheWordsForSomethingElse;

/** A yes a reading could be given, offered only where what it agrees to is said in words this app has, and otherwise said to need an update. */
final readonly class WhetherAYesIsOffered
{
    /**
     * @param bool   $agreeable  whether the yes is offered
     * @param string $notOffered the catalogue key saying it is not offered for a word this app has no word for, or empty
     */
    private function __construct(public bool $agreeable, public string $notOffered) {}

    /** A yes the reading could be given, where what it agrees to is or is not said in words this app has. */
    public static function where(bool $agreeable, bool $saidInWordsThisAppHas): self
    {
        return new self(
            $agreeable && $saidInWordsThisAppHas,
            $agreeable && ! $saidInWordsThisAppHas ? TheWordsForSomethingElse::NOT_OFFERED : '',
        );
    }
}
