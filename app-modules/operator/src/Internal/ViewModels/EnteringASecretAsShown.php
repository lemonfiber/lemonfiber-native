<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** Entering a secret a service held back waits for, as the screen offers it, never with what is typed. */
final readonly class EnteringASecretAsShown
{
    /**
     * @param string  $open    the secret whose field is open, blank while none is
     * @param bool    $running whether a value is on its way to the stack, so no other is taken
     * @param AnOffer $offer   what entering a secret is offered as, asked of the stack
     */
    public function __construct(
        public string $open,
        public bool $running,
        public AnOffer $offer,
    ) {}
}
