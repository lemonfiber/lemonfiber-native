<?php

declare(strict_types=1);

namespace Bootstrap\Composition\NativePHP;

use Modules\Sdk\Api\TheAttemptInHand;

/**
 * What the app does when a screen opens, or is uncovered again.
 *
 * Whatever was confirmed on the screen before it and never answered is let go
 * of, so the same thing confirmed after leaving a screen is an attempt of its
 * own.
 */
final readonly class WhenAScreenComesToTheFront
{
    public function __construct(private TheAttemptInHand $attempt) {}

    /** Heard from the dispatcher, for a screen mounted and for one resumed. */
    public function handle(): void
    {
        $this->attempt->letGo();
    }
}
