<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** Where removing everything lemonfiber keeps has got to, flattened for a template. */
final readonly class TheForgettingTurnedOutToBe implements SaysWhereTheWorkStands
{
    /**
     * @param WhereTheWorkStands             $stands         where the work stands, and whether the stack could be asked at all
     * @param ARefusalAsShown|null          $refused      the stack's refusal, where it refused
     * @param WhatIsKeptTurnedOutToBe|null  $wouldGo      the stack's list of what would go, where it answered the asking without a yes, or of what it keeps, where it names how far removing it went in a word this app has no word for
     * @param WhatForgettingTakesAsShown|null $takes      what goes with that list and what holds it back, where the list waits on a yes
     * @param bool                          $theWayInWent whether the yes was given and the answer could not be read, which is this app's way in having gone with the rest
     * @param WhatForgettingRemoved|null    $removed      what went and what was left, where the stack reported it removed
     * @param string                        $something    the key said where the stack names how far it went in a word this app has no word for; blank otherwise
     * @param string                        $notOffered   the key said in place of the yes this app cannot offer for it; blank otherwise
     */
    public function __construct(
        public WhereTheWorkStands $stands,
        public ?ARefusalAsShown $refused = null,
        public ?WhatIsKeptTurnedOutToBe $wouldGo = null,
        public ?WhatForgettingTakesAsShown $takes = null,
        public bool $theWayInWent = false,
        public ?WhatForgettingRemoved $removed = null,
        public string $something = '',
        public string $notOffered = '',
    ) {}
}
