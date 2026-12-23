<?php

declare(strict_types=1);

namespace Modules\Household\Internal\ViewModels;

use Modules\Kernel\Api\Language;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatCameOfTheFlag;

/**
 * What flagging a subtitle came to, as a member is told it.
 *
 * Whether another is being looked for or there was none to replace, in the
 * language the member chose, where the core answered, and what stood in the
 * way where something did.
 */
final readonly class WhatFlaggingASubtitleShows
{
    private const string LOOKING = 'household.subtitle_flag.looking';

    private const string NONE_PLACED = 'household.subtitle_flag.none_placed';

    private function __construct(
        public ?string $said,
        public string $language,
        public ?WhatStoppedAMember $stopped,
    ) {}

    /** The core said what came of the flag in `$in`. */
    public static function answered(WhatCameOfTheFlag $came, Language $in): self
    {
        return new self(match ($came) {
            WhatCameOfTheFlag::Looking => self::LOOKING,
            WhatCameOfTheFlag::NonePlaced => self::NONE_PLACED,
            WhatCameOfTheFlag::Something => TheWordsForSomethingElse::SAID,
        }, $in->englishName(), null);
    }

    /** Something stood in the way. */
    public static function stoppedBy(WhatStoppedAMember $stopped): self
    {
        return new self(null, '', $stopped);
    }
}
