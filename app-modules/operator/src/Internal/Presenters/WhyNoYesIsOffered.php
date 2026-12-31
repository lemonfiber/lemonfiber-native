<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/** Why a review that waits on a yes is drawn without one. */
final readonly class WhyNoYesIsOffered
{
    /** The catalogue key where the stack gave its review no name for a yes to carry back. */
    public const string UNNAMED = 'words.no_yes_to_send';

    /** The key for why, or empty where the yes is offered. */
    public function of(bool $isInAWordItKnows, AnOffer $offer): string
    {
        return match (true) {
            ! $isInAWordItKnows => TheWordsForSomethingElse::NOT_OFFERED,
            ! $offer->wasNamed() => self::UNNAMED,
            default => '',
        };
    }
}
