<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * How good a stack's media should be, asked of the stack rather than decided here.
 *
 * **Reviewing and agreeing are two methods.** Asked without a yes, the stack
 * answers with what the choice would come to and writes nothing, whatever the
 * choice. The yes is the name that review carried, and {@see AReviewedChoice}
 * can only be made from an answer that has one.
 *
 * Putting a preset back over a hand-edited configuration is not here. Its
 * whole effect is overwriting what the operator changed, and this app does not
 * offer that.
 */
interface ChoosingQuality
{
    /**
     * The quality in force, and whether the configuration was edited by hand.
     */
    public function inForceOn(Stack $stack, Session $session): WhatWasFoundOfTheQuality;

    /** What choosing this preset would come to, without choosing it. */
    public function wouldBe(Stack $stack, Session $session, APresetToChoose $asked): WhatTheChoiceCameTo;

    /**
     * Choose the preset that was reviewed.
     *
     * A stack whose review no longer stands writes nothing and answers with the
     * review anew, which is read and agreed to like the first. A format for music
     * is carried to its service as a job, which {@see whatBecameOf()} follows.
     */
    public function agreedTo(Stack $stack, Session $session, AReviewedChoice $agreed): WhatTheChoiceCameTo;

    /**
     * Where a format for music the stack took on as a job got to.
     *
     * @return HowAgreedWorkIsGoing<AFormatChoiceMade>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): HowAgreedWorkIsGoing;
}
