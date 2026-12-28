<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\WatchedHideAction;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\IdempotencyKey;
use Modules\Kernel\Api\InstantIsBeforeTheEpoch;
use Modules\Kernel\Api\KeepingWhatTheyWatched;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatTheirHistorySays;
use Modules\Kernel\Api\Whose;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;
use Override;

/**
 * The one place this application asks a stack what one member watched, and hides it or shows it again through `watched-hide`.
 *
 * Whose history it is goes as `member` for a member's session and not at all for the operator's: the stack decides whom it answers, and this holds no rule about it.
 */
final readonly class ViewingHistories implements KeepingWhatTheyWatched
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    #[Override]
    public function watched(Stack $stack, Session $session, Whose $whose): WhatTheirHistorySays
    {
        return $whose->either(
            operator: fn(): WhatTheirHistorySays => $this->asked($stack, $session, [], null),
            member: fn(string $member): WhatTheirHistorySays => $this->asked($stack, $session, ['member' => $member], null),
        );
    }

    #[Override]
    public function hide(Stack $stack, Session $session): WhatTheirHistorySays
    {
        return $this->asked($stack, $session, [], new WatchedHideAction(hidden: true));
    }

    #[Override]
    public function showAgain(Stack $stack, Session $session): WhatTheirHistorySays
    {
        return $this->asked($stack, $session, [], new WatchedHideAction(hidden: false));
    }

    /**
     * Their history, read under `$query`, or as `$hiding` answers it where one is asked.
     *
     * @param array<string, string> $query
     */
    private function asked(Stack $stack, Session $session, array $query, ?WatchedHideAction $hiding): WhatTheirHistorySays
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            return WhatTheirHistorySays::said(WhatTheyWatchedRead::in($hiding instanceof WatchedHideAction
                ? $client->act($hiding, IdempotencyKey::from($this->entropy->nonce())->sent(), WhoseYes::APersons)
                : $client->read(Api::WATCHED_ENDPOINT, $query)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatTheirHistorySays::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|ViewingHistoryIsUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatTheirHistorySays::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }
}
