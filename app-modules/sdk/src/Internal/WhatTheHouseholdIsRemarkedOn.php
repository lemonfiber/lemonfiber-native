<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\Sentence;
use Modules\Kernel\Api\Sentences;
use Modules\Kernel\Api\TheObstaclesNamed;
use Modules\Sdk\Api\HouseholdIsUnreadable;
use Modules\Sdk\Api\WireField;

/**
 * What a `household` payload says beside its members: the remarks the stack makes, and what it could not read.
 */
final readonly class WhatTheHouseholdIsRemarkedOn
{
    /**
     * The stack's remarks, in its words and its order.
     *
     * @param array<mixed> $data
     */
    public static function remarksIn(array $data): Sentences
    {
        $noted = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Noted, HouseholdIsUnreadable::missing(WireField::Noted))) as $position => $note) {
            $noted[] = Required::isText($note) ? Sentence::of($note) : throw HouseholdIsUnreadable::note($position);
        }

        return Sentences::of(...$noted);
    }

    /**
     * What stood in the way of reading part of the household.
     *
     * @param array<mixed> $data
     */
    public static function inTheWayIn(array $data): TheObstaclesNamed
    {
        $inTheWay = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Findings, HouseholdIsUnreadable::missing(WireField::Findings))) as $position => $obstacle) {
            $inTheWay[] = WhatEachObstacleSaid::named($obstacle, HouseholdIsUnreadable::finding($position));
        }

        return TheObstaclesNamed::of(...$inTheWay);
    }
}
