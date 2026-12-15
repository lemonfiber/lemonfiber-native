<?php

declare(strict_types=1);

namespace Modules\Connection\Internal;

use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\SecondsIn;
use Modules\Kernel\Api\Shape;
use Modules\Kernel\Api\Unsealed;
use Modules\Kernel\Api\Whose;

use function preg_match;
use function sprintf;

/**
 * When the app last said on a stack that it is in use, and whose session said it, as it is written before it is sealed.
 */
final readonly class WhenItWasSaidAsKept
{
    /** The moment and whose it was, as they are written down. */
    private const string WRITTEN = '%d %s';

    /** What was written, read back: a moment in whole seconds, a space, and whose it was. */
    private const string READ = '/\A(\d+) (.*)\z/s';

    private function __construct(private ?Instant $at, private string $whose) {}

    /** Said at this moment, with this member's session, written down. */
    public static function written(Instant $at, Whose $whose): Unsealed
    {
        return Unsealed::of(sprintf(self::WRITTEN, $at->epochSeconds(), $whose->forTheStore()));
    }

    /** Never said, or not in a way this build can read, which is due for anybody. */
    public static function never(): self
    {
        return new self(null, '');
    }

    /** What was kept, read back, or never where it does not read as a saying. */
    public static function read(Shape $shape, Unsealed $value): self
    {
        return match ($shape) {
            Shape::One => preg_match(self::READ, $value->inTheClear(), $part) === 1
                ? new self(Instant::atEpochSeconds((int) $part[1]), $part[2])
                : self::never(),
        };
    }

    /**
     * Whether it is time to say it again: for somebody else, since the app last came in front, or a day after it was said.
     */
    public function isDueFor(Whose $whose, Instant $cameToTheFront, Instant $now): bool
    {
        return ! $this->at instanceof Instant
            || $whose->forTheStore() !== $this->whose
            || $this->at->isBefore($cameToTheFront)
            || $now->epochSeconds() - $this->at->epochSeconds() >= SecondsIn::ADay->value;
    }
}
