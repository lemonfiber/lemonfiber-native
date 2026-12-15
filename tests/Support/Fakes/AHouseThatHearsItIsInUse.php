<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\HowSayingItIsInUseWent;
use Modules\Kernel\Api\SayingItIsInUse;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;

/**
 * A house answering each time the app says it is in use as a test says, and remembering whose session said it.
 */
final class AHouseThatHearsItIsInUse implements SayingItIsInUse
{
    /** @var list<string> */
    private array $heardFrom = [];

    private function __construct(private readonly HowSayingItIsInUseWent $answer) {}

    /** A house answering every saying this way. */
    public static function answering(HowSayingItIsInUseWent $answer): self
    {
        return new self($answer);
    }

    public function spoke(Stack $stack, Session $session): HowSayingItIsInUseWent
    {
        $this->heardFrom[] = $session->forTheHeader();

        return $this->answer;
    }

    /**
     * The session each saying was sent with, in order.
     *
     * @return list<string>
     */
    public function heardFrom(): array
    {
        return $this->heardFrom;
    }
}
