<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What became of the verb sent from this screen, flattened for a template.
 *
 * Every field the stack's report fills is empty until there is a report, so a
 * template cannot name what did not come back off a verb still running.
 */
final readonly class HowTheVerbWent implements SaysWhereTheWorkStands
{
    /**
     * @param WhereTheWorkStands            $stands                    where the work stands, and whether the stack could be asked at all
     * @param bool                         $wasRehearsed            whether the report is of a rehearsal, which changed nothing
     * @param ?string                      $cameToSaid              the catalogue key for what it came to, in the tense the report allows
     * @param string                       $because                 the stack's reason for declining, or empty where it ran
     * @param ?string                      $amountsToSaid           the catalogue key for what the stack says those services amount to, or empty where it did not say
     * @param bool                         $namesWhatDidNotComeBack whether a verb that brings services up ran and did not bring everything back, so what did not is named
     * @param list<AServiceNotBackAsShown> $notBack                 every service short of running, with where it stood
     * @param ?string                      $leftOutSaid             the catalogue key for a service left out, in the tense the report allows
     * @param list<AServiceLeftOutAsShown> $leftOut                 the services the plan left out, each with what it needed
     * @param list<APortHeldAsShown>       $portsHeld               the ports it wanted that something else holds, each naming what holds it
     * @param list<AnEditAsShown>          $editsKept               the stack files the operator edited, which it left as they set them
     * @param list<AMoveInPlaceAsShown>    $movesOnOffer            the moves in place and the plugin updates on offer, which the verb did not take
     * @param list<AMoveInPlaceAsShown>    $guards                  each of lemonfiber's own guards it moved, would move or could not
     * @param list<AnInstallOfferedAsShown> $installs               each part a start offers to install, which nobody has said yes to
     * @param string                       $installOffer            the name the stack gave those installs, which a yes carries back, or empty where it answered none
     * @param list<string>                 $startsAgain             each running service of another part that installing them stops and starts again
     * @param list<string>                 $withoutRender           each service it wrote without the host's render devices, in the stack's words
     * @param string                       $whyNoRender             why the group owning those devices was not asked or not kept, or empty
     * @param ?string                      $commandSaid             the catalogue key for the command, in the tense the report allows, or null where nothing ran
     * @param string                       $command                 the command line the stack ran, or would run, as somebody would type it
     * @param TheProofsOwedAsShown         $proofs                  what it came to for each service it started for the first time
     * @param WhatAVerbLeftAsShown         $left                    what it left running that is not as the stack is written
     * @param TheStepsUnsettledAsShown $unsettled each step after it that did not come through
     * @param bool                         $failed                  whether the command it ran failed, which is said ahead of everything else it came to
     * @param list<string>                       $commandWrote            each of the last lines that command wrote before it failed
     * @param list<AServiceFellAsShown> $fell each service it brought up that did not stay up
     */
    public function __construct(
        public WhereTheWorkStands $stands,
        public bool $wasRehearsed,
        public ?string $cameToSaid,
        public string $because,
        public ?string $amountsToSaid,
        public bool $namesWhatDidNotComeBack,
        public array $notBack,
        public ?string $leftOutSaid,
        public array $leftOut,
        public array $portsHeld,
        public array $editsKept,
        public array $movesOnOffer,
        public array $guards,
        public array $installs,
        public string $installOffer,
        public array $startsAgain,
        public array $withoutRender,
        public string $whyNoRender,
        public ?string $commandSaid,
        public string $command,
        public TheProofsOwedAsShown $proofs,
        public WhatAVerbLeftAsShown $left = new WhatAVerbLeftAsShown(),
        public TheStepsUnsettledAsShown $unsettled = new TheStepsUnsettledAsShown(),
        public bool $failed = false,
        public array $commandWrote = [],
        public array $fell = [],
    ) {}
}
