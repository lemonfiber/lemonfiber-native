<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One value a setting accepts: the value, what other settings have to hold for it to be a choice, whether it is one now, and what choosing it means where the stack says.
 */
final readonly class AChoice
{
    private function __construct(private string $value, private WhatAChoiceNeeds $needs, private bool $open, private WhatItIsFor $description) {}

    /** As the stack said it. */
    public static function of(string $value, WhatAChoiceNeeds $needs, bool $open): self
    {
        return new self($value, $needs, $open, WhatItIsFor::nothing());
    }

    /** The same value, saying what choosing it means as the stack wrote it, or nothing where it says nothing. */
    public function describedAs(WhatItIsFor $description): self
    {
        return new self($this->value, $this->needs, $this->open, $description);
    }

    /** The value, exactly as the stack wrote it. */
    public function value(): string
    {
        return $this->value;
    }

    /** What other settings have to hold for it to be a choice. */
    public function needs(): WhatAChoiceNeeds
    {
        return $this->needs;
    }

    /** What choosing it means, as the stack wrote it, or nothing where it says nothing. */
    public function description(): WhatItIsFor
    {
        return $this->description;
    }

    /** Whether it is a choice now, as the stack said. */
    public function isOpenNow(): bool
    {
        return $this->open;
    }
}
