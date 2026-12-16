<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Modules\Kernel\Api\FlaggingASubtitle;
use Modules\Kernel\Api\HoldingId;
use Modules\Kernel\Api\HowFlaggingASubtitleWent;
use Modules\Kernel\Api\Language;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatCameOfTheFlag;

/**
 * A house answering every flag as a test says, and remembering each title and language it was sent.
 */
final class AHouseThatTakesFlags implements FlaggingASubtitle
{
    /** @var list<array{string, string}> */
    private array $sent = [];

    private function __construct(private readonly HowFlaggingASubtitleWent $answer) {}

    /** A house answering every flag this way. */
    public static function answering(HowFlaggingASubtitleWent $answer): self
    {
        return new self($answer);
    }

    /** A house looking for another subtitle for every flag. */
    public static function looking(): self
    {
        return new self(HowFlaggingASubtitleWent::answered(WhatCameOfTheFlag::Looking));
    }

    public function flag(Stack $stack, Session $session, HoldingId $title, Language $language): HowFlaggingASubtitleWent
    {
        $this->sent[] = [$title->named(), $language->value];

        return $this->answer;
    }

    /** @return list<array{string, string}> each title and language code sent, in order */
    public function sent(): array
    {
        return $this->sent;
    }
}
