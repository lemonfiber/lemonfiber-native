<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;
use Modules\Sdk\Internal\TheWordsItReads;

use function sprintf;

/**
 * An upkeep reading arrived in a shape this side cannot render.
 *
 * Its own refusal rather than a shared one, for the reason every reader here
 * has its own: what an operator is told depends on which half of the
 * conversation went wrong, and a payload short of a field is the stack's half.
 */
final class UpkeepIsUnreadable extends InvalidArgumentException
{
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf('An update reading arrived without its `%s`.', $field->value));
    }


    /** One of the changes an update would make, named by where it sat. */
    public static function change(int $position): self
    {
        return new self(sprintf('Change %d in the update could not be read.', $position + 1));
    }

    /**
     * One service's share of an applied update, named by where it sat.
     *
     * One refusal for the row rather than one per field. Which of the three a
     * row was short of is not a different evening for the operator — the update
     * is reported and this side cannot say what became of that service — and
     * three refusals would be three sentences saying so.
     */
    public static function applied(int $position): self
    {
        return new self(sprintf('Service %d in the applied update could not be read.', $position + 1));
    }

    /** A part the reading carries, at the place named, is absent or not what the contract says. */
    public static function at(string $where): self
    {
        return new self(sprintf('The update envelope has no readable `%s`. This answer did not come from a lemonfiber of a version this app can read.', $where));
    }

    /** A word from a closed set where this app reads another, with the words it reads. */
    public static function word(string $where, string $said, string ...$accepted): self
    {
        return new self(sprintf('The update envelope says `%s` is `%s`, and this app reads %s.', $where, $said, TheWordsItReads::quoted(...$accepted)));
    }
}
