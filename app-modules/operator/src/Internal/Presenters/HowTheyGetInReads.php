<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AMomentOfTheirWayIn;
use Modules\Kernel\Api\HowAMemberGetsIn;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\WhatHappenedToTheirWayIn;
use Modules\Operator\Internal\ViewModels\ALineToSay;
use Modules\Operator\Internal\ViewModels\AMomentToSayAsShown;
use Modules\Operator\Internal\ViewModels\HowTheyGetInAsShown;

/** How a member gets in, as the operator reads it: the stack's sentences, then each moment as a span from now. */
final readonly class HowTheyGetInReads
{
    public function at(HowAMemberGetsIn $getsIn, Instant $now): HowTheyGetInAsShown
    {
        $moments = [];

        foreach ($getsIn as $moment) {
            $moments[] = $this->moment($moment, $now);
        }

        return new HowTheyGetInAsShown($getsIn->inTheStacksWords(), $getsIn->aboutTheLock(), $moments, $getsIn->host() === '' ? null : new ALineToSay(
            $getsIn->hasAccepted() ? 'stacks.invitation.elsewhere.gets_in' : 'stacks.invitation.elsewhere.not_accepted',
            ['host' => $getsIn->host()],
        ));
    }

    private function moment(AMomentOfTheirWayIn $moment, Instant $now): AMomentToSayAsShown
    {
        $isAhead = $moment->at()->isAfter($now);

        return new AMomentToSayAsShown(
            match ($moment->what()) {
                WhatHappenedToTheirWayIn::ChoseOnThePage => 'stacks.invitation.gets_in.chose_on_the_page',
                WhatHappenedToTheirWayIn::ChoseInTheApp => 'stacks.invitation.gets_in.chose_in_the_app',
                WhatHappenedToTheirWayIn::ChoseAtTheMediaServer => 'stacks.invitation.gets_in.chose_at_the_media_server',
                WhatHappenedToTheirWayIn::ChoseSomewhere => 'stacks.invitation.gets_in.chose',
                WhatHappenedToTheirWayIn::UsedTheirCode => 'stacks.invitation.gets_in.used_their_code',
                WhatHappenedToTheirWayIn::WasInvited => 'stacks.invitation.gets_in.invited',
                WhatHappenedToTheirWayIn::TheirLinkEnds => $isAhead ? 'stacks.invitation.gets_in.link_works' : 'stacks.invitation.gets_in.link_ran_out',
                WhatHappenedToTheirWayIn::WasTried => 'stacks.invitation.gets_in.tried',
                WhatHappenedToTheirWayIn::WasLocked => 'stacks.invitation.gets_in.locked',
                WhatHappenedToTheirWayIn::TheLockEnds => $isAhead ? 'stacks.invitation.gets_in.lock_ends' : 'stacks.invitation.gets_in.lock_ended',
            },
            $isAhead ? AgoAsShown::until($moment->at(), $now) : AgoAsShown::since($moment->at(), $now),
        );
    }
}
