<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\SubtitleFlagAction;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\FlaggingASubtitle;
use Modules\Kernel\Api\HoldingId;
use Modules\Kernel\Api\HowFlaggingASubtitleWent;
use Modules\Kernel\Api\IdempotencyKey;
use Modules\Kernel\Api\Language;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;
use Override;

/**
 * Flagging a subtitle through the core's `subtitle-flag` action, which answers at once rather than with a job.
 *
 * Sent with the member's own session, so the core resolves the title through
 * that member's shelf alone, naming the language by the name the house gives
 * it, under a key of its own each time it is sent.
 */
final readonly class Flaggers implements FlaggingASubtitle
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    #[Override]
    public function flag(Stack $stack, Session $session, HoldingId $title, Language $language): HowFlaggingASubtitleWent
    {
        $client = GatedClient::of($this->clients, $stack, $session);
        $key = IdempotencyKey::from($this->entropy->nonce());

        try {
            return HowFlaggingASubtitleWent::answered(WhatFlaggingCameTo::in($client->act(new SubtitleFlagAction(language: $language->englishName(), id: $title->named()), $key->sent(), WhoseYes::APersons)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return HowFlaggingASubtitleWent::refused(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|FlagIsUnreadable $why) {
            return HowFlaggingASubtitleWent::refused($this->clients->whatStoodInTheWay($stack, $why));
        }
    }
}
