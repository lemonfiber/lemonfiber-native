<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Ending or giving one grant, agreed to against the reading the operator was shown.
 *
 * The yes quotes the reading's name, so a grant whose reading has since moved
 * is refused by the stack rather than changed on the strength of an old one.
 */
final readonly class AGrantChangeAgreed
{
    private function __construct(private ChangingAGrant $how, private ACredentialGrant $grant, private string $agreement) {}

    /** Agreed against that reading of that change to that grant; anything else, or a grant either names in a word this app has no word for, is refused. */
    public static function after(AGrantChange $reading, ChangingAGrant $how, ACredentialGrant $grant): self
    {
        if (! $reading->readsAChangeOf($how, $grant)) {
            throw AGrantChangeWasNotRead::before($how, $grant);
        }

        if (! $grant->isOffered() || ! $reading->grant()->isOffered()) {
            throw NotAWordToSend::for('grant');
        }

        return new self($how, $grant, $reading->agreement());
    }

    public function how(): ChangingAGrant
    {
        return $this->how;
    }

    public function grant(): ACredentialGrant
    {
        return $this->grant;
    }

    /** The name of the reading agreed to. */
    public function agreement(): string
    {
        return $this->agreement;
    }
}
