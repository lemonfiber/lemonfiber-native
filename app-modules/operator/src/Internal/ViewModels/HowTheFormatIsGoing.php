<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** A format for music the stack took on as a job, as the screen that chose it draws it. */
final readonly class HowTheFormatIsGoing implements SaysWhereTheWorkStands
{
    /**
     * @param WhereTheWorkStands $stands where the job stands, and whether the stack could be asked at all
     * @param string             $said   the catalogue key for what is said of it, or empty where nothing is or its answer is drawn instead
     */
    public function __construct(public WhereTheWorkStands $stands, public string $said = '') {}
}
