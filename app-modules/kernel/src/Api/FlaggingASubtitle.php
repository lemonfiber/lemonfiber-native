<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A member flagging the subtitle on a film or an episode of theirs as wrong, in one of the household's subtitle languages.
 *
 * The core resolves the title through the member's own shelf and answers
 * only whether another subtitle is being looked for; no placement, provider
 * or file reaches the phone.
 */
interface FlaggingASubtitle
{
    /** Flag the subtitle in `$language` on the title or episode the shelf lists as `$title`. */
    public function flag(Stack $stack, Session $session, HoldingId $title, Language $language): HowFlaggingASubtitleWent;
}
