<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A change of one setting the operator agreed to, having read what it comes to.
 *
 * {@see Adjusting::agreedTo()} takes one of these and nothing else, and the only
 * way to make one is from a review that takes a yes. It holds the value that was
 * reviewed and the name the stack gave that review, so what is written is what
 * was read, whatever has been typed since.
 */
final readonly class ASettingAgreed
{
    private function __construct(private WhatToSet $asked, private AnOffer $offer) {}

    /** The change asked for, against the stack's review of it; a review that takes no yes is refused. */
    public static function having(WhatToSet $asked, WhereTheChangeStands $reviewed): self
    {
        return $reviewed->takesAYes() ? new self($asked, $reviewed->offer()) : throw ThereIsNothingToAgreeTo::reviewed($reviewed->stance);
    }

    /** The setting and the value that were reviewed. */
    public function asked(): WhatToSet
    {
        return $this->asked;
    }

    /** The name of the review agreed to. */
    public function offer(): AnOffer
    {
        return $this->offer;
    }
}
