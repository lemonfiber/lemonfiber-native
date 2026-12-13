<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;
use Modules\Sdk\Internal\TheWordsItReads;

use function sprintf;

/**
 * The `walkthrough-offer` envelope did not hold what the contract says it holds.
 */
final class WalkOnOfferIsUnreadable extends InvalidArgumentException
{
    /** A field it needs is missing or not what the contract says. */
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf(
            'The walkthrough-offer envelope has no readable `%s`. This answer did not come from a lemonfiber of a version this app can read.',
            $field->value,
        ));
    }

    /** It offered a walk and named a reason not to, or did neither. */
    public static function notOneOfThem(NamesAWireField $offer, NamesAWireField $not): self
    {
        return new self(sprintf(
            'The walkthrough-offer envelope carries `%s` or `%s`, and this one carries both or neither.',
            $offer->value,
            $not->value,
        ));
    }

    /** A word with no case here. */
    public static function word(NamesAWireField $field, string $said, string ...$accepted): self
    {
        return new self(sprintf(
            'The walkthrough-offer envelope says `%s` is `%s`, and this app reads %s.',
            $field->value,
            $said,
            TheWordsItReads::quoted(...$accepted),
        ));
    }
}
