<?php

declare(strict_types=1);

namespace Tests\Support;

use function __;

use Modules\Kernel\Api\AStepUnsettled;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\TheStepsUnsettled;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Modules\Kernel\Api\WhatFollowedTheAct;

/** One step after an act that did not come through, as the wire carries it, as the kernel holds it and as a screen draws it. */
final readonly class AStepLeftUnsettled
{
    private const string STEP = 'the routes the proxy serves';

    private const string WHY = 'The proxy did not answer.';

    private const string REMEDY = 'Start the stack again';

    private const string COMMAND = 'lemonfiber up';

    /** @return list<array<string, mixed>> */
    public static function onTheWire(): array
    {
        return [['step' => self::STEP, 'why' => self::WHY, 'remedy' => ['action' => self::REMEDY, 'detail' => self::COMMAND]]];
    }

    public static function steps(): TheStepsUnsettled
    {
        return TheStepsUnsettled::these(AStepUnsettled::said(self::STEP, self::WHY, Remedy::pointing(self::REMEDY, self::COMMAND)));
    }

    /** That step beside an act that moved no guard. */
    public static function afterTheAct(): WhatFollowedTheAct
    {
        return WhatFollowedTheAct::said(WhatBecameOfTheMovesInPlace::none(), self::steps());
    }

    /**
     * Every line a screen draws of it, in order.
     *
     * @return list<mixed>
     */
    public static function drawn(): array
    {
        return [__('health.unsettled.heading'), __('health.unsettled.means'), self::STEP, self::WHY, __('stacks.refusal.remedy', ['remedy' => self::REMEDY]), self::COMMAND];
    }
}
