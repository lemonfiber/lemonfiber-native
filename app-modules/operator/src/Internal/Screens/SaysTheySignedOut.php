<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use function is_string;

use Modules\Connection\Api\HowTheSignInWent;
use Modules\Kernel\Api\WhatSigningOutCameTo;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeComponent;

/**
 * The sign-in opened by signing out, saying the person signed out and whether the stack heard it.
 *
 * @phpstan-require-extends NativeComponent
 */
trait SaysTheySignedOut
{
    /** Open saying how signing out went, where signing out is what opened this. */
    public function mount(): void
    {
        $came = $this->data(AStacksScreen::SIGNING_OUT_CAME_TO);
        $signedOut = is_string($came) ? WhatSigningOutCameTo::tryFrom($came) : null;

        if ($signedOut instanceof WhatSigningOutCameTo) {
            $this->went = HowTheSignInWent::afterSigningOut($signedOut);
        }
    }
}
