<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AStepUnsettled;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\TheStepsUnsettled;
use Modules\Kernel\Api\WhatFollowedTheAct;
use Modules\Sdk\Api\WireAftermath;
use Modules\Sdk\Api\WireField;

/** What an act did beside itself, as every report of an act carries it, refused in the words of the envelope it sits in. */
final readonly class WhatFollowedSent
{
    /** @param array<array-key, mixed> $data */
    public static function in(array $data, InvalidArgumentException $guardsUnreadable, InvalidArgumentException $stepsUnreadable): WhatFollowedTheAct
    {
        return WhatFollowedTheAct::said(MovesInPlaceSent::guards($data, $guardsUnreadable), self::unsettled($data, $stepsUnreadable));
    }

    /**
     * Each step that did not come through, in the stack's order; none where the answer names none.
     *
     * @param array<array-key, mixed> $data
     */
    public static function unsettled(array $data, InvalidArgumentException $refused): TheStepsUnsettled
    {
        $steps = [];

        foreach (Optional::rows($data, WireAftermath::Unsettled, $refused) as $row) {
            if (! is_array($row)) {
                throw $refused;
            }

            $remedy = Required::rows($row, WireField::Remedy, $refused);
            $steps[] = AStepUnsettled::said(
                Required::text($row, WireField::Step, $refused),
                Required::text($row, WireField::Why, $refused),
                Remedy::pointing(Required::text($remedy, WireField::Action, $refused), Optional::text($remedy, WireField::Detail, $refused)),
            );
        }

        return TheStepsUnsettled::these(...$steps);
    }
}
