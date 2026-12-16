<?php

declare(strict_types=1);

namespace Modules\Household\Internal;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Household\Internal\ViewModels\TheLanguagesToFlagIn;
use Modules\Household\Internal\ViewModels\WhatFlaggingASubtitleShows;
use Modules\Household\Internal\ViewModels\WhatStoppedAMember;
use Modules\Kernel\Api\FlaggingASubtitle;
use Modules\Kernel\Api\HoldingId;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Language;
use Modules\Kernel\Api\ListingSubtitleLanguages;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatCameOfTheFlag;

/**
 * A wrong subtitle, flagged from a title's page: the house's subtitle languages to flag in, and the flag, asked with the member's session.
 *
 * A session the stack refused is let go of here, where the refusal is in hand.
 */
final readonly class TheSubtitlesToFlag
{
    use LetsGoOfARefusedSession;

    public function __construct(
        private SecureStorage $storage,
        private ListingSubtitleLanguages $house,
        private FlaggingASubtitle $flagging,
    ) {}

    /** The house's subtitle languages, or none where it names none or could not be asked. */
    public function languagesOn(Stack $stack): TheLanguagesToFlagIn
    {
        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheLanguagesToFlagIn => $this->house->subtitleLanguagesOf($stack, $session)->either(
                told: TheLanguagesToFlagIn::of(...),
                refused: $this->lettingGoIfRefused($stack, $session, static fn(): TheLanguagesToFlagIn => TheLanguagesToFlagIn::none()),
            ),
            notHeld: static fn(): TheLanguagesToFlagIn => TheLanguagesToFlagIn::none(),
        );
    }

    /** Flag the subtitle in `$language` on the film or episode `$title` names. */
    public function flag(Stack $stack, HoldingId $title, Language $language): WhatFlaggingASubtitleShows
    {
        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): WhatFlaggingASubtitleShows => $this->flagging->flag($stack, $session, $title, $language)->either(
                answered: static fn(WhatCameOfTheFlag $came): WhatFlaggingASubtitleShows => WhatFlaggingASubtitleShows::answered($came, $language),
                refused: $this->lettingGoIfRefused($stack, $session, static fn(Obstacle $why): WhatFlaggingASubtitleShows => WhatFlaggingASubtitleShows::stoppedBy(WhatStoppedAMember::by($why))),
            ),
            notHeld: static fn(): WhatFlaggingASubtitleShows => WhatFlaggingASubtitleShows::stoppedBy(WhatStoppedAMember::by(Obstacle::of(KindOfObstacle::CredentialWasRefused))),
        );
    }
}
