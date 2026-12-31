<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A quality choice the operator agreed to, having read what it comes to.
 *
 * {@see ChoosingQuality::agreedTo()} takes one of these and nothing else, and the
 * only way to make one is from an answer that takes a yes. It holds the choice
 * that was reviewed and the name the stack gave that review, so what is recorded
 * is what was read.
 */
final readonly class AReviewedChoice
{
    private function __construct(private APresetToChoose $asked, private AnOffer $offer) {}

    /** The choice asked for, against the stack's review of it; an answer that takes no yes is refused. */
    public static function having(APresetToChoose $asked, TheQualityChosen|AFormatChoiceMade $reviewed): self
    {
        return $reviewed->takesAYes() ? new self($asked, $reviewed->offer()) : throw ThereIsNothingToAgreeTo::chosen($reviewed->became());
    }

    /** The choice that was reviewed. */
    public function asked(): APresetToChoose
    {
        return $this->asked;
    }

    /** The name of the review agreed to. */
    public function offer(): AnOffer
    {
        return $this->offer;
    }
}
