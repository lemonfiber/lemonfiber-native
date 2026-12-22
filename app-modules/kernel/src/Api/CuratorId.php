<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function is_int;
use function is_string;
use function sprintf;
use function trim;

/**
 * What a curator calls one thing it holds of its media: a title, an item or a file.
 *
 * Opaque. It is a whole number from one curator and text from another, and it
 * is asked back as the one it was, so `7` and `'7'` are two ids and neither is
 * ever read for the other.
 */
final readonly class CuratorId
{
    private function __construct(private string|int $given) {}

    /** The id as the curator gave it; blank text is refused. */
    public static function given(string|int $id): self
    {
        if (is_string($id) && trim($id) === '') {
            throw CuratorIdIsBlank::whereOneWasExpected();
        }

        return new self($id);
    }

    /** The id as the curator gave it, for showing and for asking with. */
    public function asGiven(): string|int
    {
        return $this->given;
    }

    /** The id as one word in a key, where a number and the text that spells it stay apart. */
    public function inAKey(): string
    {
        return is_int($this->given) ? sprintf('%d', $this->given) : sprintf('"%s"', $this->given);
    }
}
