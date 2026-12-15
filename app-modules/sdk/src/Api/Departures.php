<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Exception\AnswerUnusable;
use Lemonfiber\Sdk\Exception\Busy;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\Failed;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\TooManyAttempts;
use Lemonfiber\Sdk\Exception\Unreachable;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SigningOut;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatSigningOutCameTo;
use Modules\Sdk\Internal\GatedClient;

/**
 * Ending the session this phone holds for a stack, heard wherever the stack answered the request and unheard wherever nothing that could end it answered.
 */
final readonly class Departures implements SigningOut
{
    public function __construct(private Clients $clients) {}

    public function signOut(Stack $stack, Session $session): WhatSigningOutCameTo
    {
        try {
            GatedClient::of($this->clients, $stack, $session)->signOut();
        } catch (TooManyAttempts|Busy|Failed|CertificateWasRefused|Unreachable|AnswerUnusable) {
            return WhatSigningOutCameTo::Unheard;
        } catch (RequestFailed) {
            return WhatSigningOutCameTo::Heard;
        }

        return WhatSigningOutCameTo::Heard;
    }
}
