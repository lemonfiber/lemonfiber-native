<?php

declare(strict_types=1);

namespace Tests\Support;

use function implode;

use Modules\Kernel\Api\ARefusalInItsWords;

use function sprintf;

/** Every remedy a refusal gives, in its order, as one line a contract compares. */
final readonly class WaysOut
{
    public static function of(ARefusalInItsWords $why): string
    {
        $ways = [];

        foreach ($why->remedies() as $remedy) {
            $ways[] = $remedy->detail() === '' ? $remedy->action() : sprintf('%s (%s)', $remedy->action(), $remedy->detail());
        }

        return implode(' | ', $ways);
    }
}
