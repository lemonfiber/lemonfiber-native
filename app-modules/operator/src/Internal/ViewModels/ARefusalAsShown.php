<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Remedy;

/** A stack's refusal in its own words, flattened for a template. */
final readonly class ARefusalAsShown
{
    /**
     * @param string $said    the stack's one sentence, blank where it gave none this app can show
     * @param string $meaning what the sentence means, blank where the stack said no more
     * @param string $named   what the refusal named, blank where it named nothing
     * @param list<Remedy> $remedies every way out the stack gives, the likeliest first
     * @param string $code the stack's code for it, where it gave no sentence, or blank
     */
    public function __construct(
        public string $said,
        public string $meaning,
        public string $named,
        public array $remedies,
        public string $code = '',
    ) {}

    /** This refusal, each part left empty where the stack gave none. */
    public static function of(ARefusalInItsWords $why): self
    {
        return new self(said: $why->summary(), meaning: $why->meaning(), named: $why->named()->forTheOperator(), remedies: [...$why->remedies()]);
    }

    /** What the stack refused with, in its words or by its code, or null where this is no refusal. */
    public static function in(Obstacle $why): ?self
    {
        return $why->is(KindOfObstacle::StackRefused)
            ? $why->refusal(said: self::of(...), coded: static fn(string $code): self => new self(said: '', meaning: '', named: '', remedies: [], code: $code))
            : null;
    }
}
