<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\WhetherTypingIsEncrypted;
use Modules\Operator\Internal\TheCodesDrawn;
use Modules\Operator\Internal\ViewModels\ALinkToHandAsShown;
use Modules\Operator\Internal\ViewModels\AWayInAsShown;

/** What an invitation or a reset hands somebody to get in with, as the operator reads it. */
final readonly class HowAWayInReads
{
    /** The personal link as something a code is drawn of, or nothing where there is none. */
    public function page(AnInvitation $invitation): AnAddressToHand
    {
        return $invitation->wayIn()->link(
            by: static fn(string $link): AnAddressToHand => AnAddressToHand::at($link, ''),
            none: AnAddressToHand::none(...),
        );
    }

    /** What is handed over, with the codes drawn for it. */
    public function handed(AnInvitation $invitation, TheCodesDrawn $drawn, Instant $now): AWayInAsShown
    {
        $wayIn = $invitation->wayIn();
        $app = $this->link($invitation->toHand()->address()->joining(), $drawn);

        return $wayIn->link(
            by: fn(string $link, Instant $until, WhetherTypingIsEncrypted $typing): AWayInAsShown => new AWayInAsShown(
                app: $app,
                web: $this->link($this->page($invitation), $drawn),
                typingSaid: match ($typing) {
                    WhetherTypingIsEncrypted::Encrypted => 'stacks.invitation.page.encrypted',
                    WhetherTypingIsEncrypted::InTheClear => 'stacks.invitation.page.in_the_clear',
                },
                until: AgoAsShown::until($until, $now),
                code: $wayIn->code(),
            ),
            none: static fn(): AWayInAsShown => new AWayInAsShown($app, null, '', AgoAsShown::saysNothing(), $wayIn->code()),
        );
    }

    private function link(AnAddressToHand $address, TheCodesDrawn $drawn): ?ALinkToHandAsShown
    {
        return $address->url() === '' ? null : new ALinkToHandAsShown($address->url(), new HowACodeReads()->squares($drawn->for($address)));
    }
}
