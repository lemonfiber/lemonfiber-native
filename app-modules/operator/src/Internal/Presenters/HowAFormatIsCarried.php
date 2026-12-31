<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\ViewModels\HowTheFormatIsGoing;
use Modules\Operator\Internal\ViewModels\WhereTheWorkStands;

/** Folds a format for music the stack took on as a job into what the screen that chose it draws. */
final readonly class HowAFormatIsCarried
{
    /** The key said while the stack carries the format to its service. */
    public const string TAKEN_ON = 'quality.carrying.taken_on';

    /** The key said where the stack has no outcome for it, so whether it was chosen is not known. */
    public const string ENDED = 'quality.carrying.ended';

    /** The key said where what was agreed to has moved and nothing was chosen. */
    public const string MOVED = 'quality.carrying.moved';

    /** No format is being carried anywhere. */
    public function nothing(): HowTheFormatIsGoing
    {
        return new HowTheFormatIsGoing(WhereTheWorkStands::notAsked());
    }

    /** The stack is at it. */
    public function underway(): HowTheFormatIsGoing
    {
        return new HowTheFormatIsGoing(WhereTheWorkStands::running(), self::TAKEN_ON);
    }

    /** The stack answered, and what the choice came to is drawn in its own place. */
    public function answered(): HowTheFormatIsGoing
    {
        return new HowTheFormatIsGoing(WhereTheWorkStands::answered());
    }

    /** The stack has no outcome for it any more. */
    public function ended(?WhyTheWorkEnded $why): HowTheFormatIsGoing
    {
        return new HowTheFormatIsGoing(WhereTheWorkStands::ended($why), self::ENDED);
    }

    /** What was agreed to has moved, and nothing was chosen. */
    public function moved(): HowTheFormatIsGoing
    {
        return new HowTheFormatIsGoing(WhereTheWorkStands::answered(), self::MOVED);
    }

    /** What stood in the way of asking after it. */
    public function met(Obstacle $why): HowTheFormatIsGoing
    {
        return new HowTheFormatIsGoing(WhereTheWorkStands::met($why));
    }

    /** This phone holds no session for the stack. */
    public function signedOut(): HowTheFormatIsGoing
    {
        return new HowTheFormatIsGoing(WhereTheWorkStands::signedOut());
    }
}
