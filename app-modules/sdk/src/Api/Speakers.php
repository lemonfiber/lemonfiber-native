<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\SpokeAction;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\HowSayingItIsInUseWent;
use Modules\Kernel\Api\IdempotencyKey;
use Modules\Kernel\Api\SayingItIsInUse;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;
use Override;

/**
 * Saying a member's app is in use through the core's `spoke` action, which answers at once rather than with a job.
 *
 * Sent with the member's own session, so the core renews that member's grant
 * alone, under a key of its own each time it is sent.
 */
final readonly class Speakers implements SayingItIsInUse
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    #[Override]
    public function spoke(Stack $stack, Session $session): HowSayingItIsInUseWent
    {
        $client = GatedClient::of($this->clients, $stack, $session);
        $key = IdempotencyKey::from($this->entropy->nonce());

        try {
            return HowSayingItIsInUseWent::renewed(WhatSayingItIsInUseCameTo::in($client->act(new SpokeAction(), $key->sent(), WhoseYes::Nobodys)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return HowSayingItIsInUseWent::refused(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|RenewalIsUnreadable $why) {
            return HowSayingItIsInUseWent::refused($this->clients->whatStoodInTheWay($stack, $why));
        }
    }
}
