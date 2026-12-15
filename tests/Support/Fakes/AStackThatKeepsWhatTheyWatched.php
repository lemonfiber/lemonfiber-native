<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\KeepingWhatTheyWatched;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatTheirHistorySays;
use Modules\Kernel\Api\WhatTheyWatched;
use Modules\Kernel\Api\Whose;

use function sprintf;

use Tests\Support\TheWordCarriedOut;

/**
 * A stack answering a member's viewing history as a test says, recording each thing it is asked and as whom.
 */
final class AStackThatKeepsWhatTheyWatched implements KeepingWhatTheyWatched
{
    /** @var list<string> */
    private array $asked = [];

    private function __construct(private readonly WhatTheirHistorySays $answer, private readonly WhatTheirHistorySays $acted) {}

    /** A stack answering this, and answering hiding or showing it with the same. */
    public static function with(WhatTheyWatched $said): self
    {
        return new self(WhatTheirHistorySays::said($said), WhatTheirHistorySays::said($said));
    }

    /** A stack the member could not reach, for the reason given. */
    public static function met(Obstacle $why): self
    {
        return new self(WhatTheirHistorySays::met($why), WhatTheirHistorySays::met($why));
    }

    /** The same stack, answering hiding or showing it with `$acted`. */
    public function acting(WhatTheyWatched $acted): self
    {
        return new self($this->answer, WhatTheirHistorySays::said($acted));
    }

    /** @return list<string> each thing asked, in order */
    public function asked(): array
    {
        return $this->asked;
    }

    public function watched(Stack $stack, Session $session, Whose $whose): WhatTheirHistorySays
    {
        $this->asked[] = sprintf('watched as %s', $whose->either(
            operator: static fn(): TheWordCarriedOut => new TheWordCarriedOut('the operator'),
            member: static fn(string $member): TheWordCarriedOut => new TheWordCarriedOut($member),
        )->said);

        return $this->answer;
    }

    public function hide(Stack $stack, Session $session): WhatTheirHistorySays
    {
        $this->asked[] = 'hide';

        return $this->acted;
    }

    public function showAgain(Stack $stack, Session $session): WhatTheirHistorySays
    {
        $this->asked[] = 'show again';

        return $this->acted;
    }
}
