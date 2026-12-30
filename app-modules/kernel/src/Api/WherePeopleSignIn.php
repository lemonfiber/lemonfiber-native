<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * Where people make their account, while the media server the household watches from signs its own people in.
 *
 * In the stack's words, with the address it is reached at where the stack could
 * say it. Nobody is invited to such a server, so this stands where the
 * invitation would.
 */
final readonly class WherePeopleSignIn
{
    private function __construct(private string $said, private AnAddressToHand $address) {}

    /** In that server itself, as the stack says it; a blank sentence is refused. */
    public static function there(string $said, AnAddressToHand $address): self
    {
        if (trim($said) === '') {
            throw InvitationSaysNothing::about('said');
        }

        return new self($said, $address);
    }

    /** With an invitation, so there is nothing else to say. */
    public static function byInvitation(): self
    {
        return new self('', AnAddressToHand::none());
    }

    /** Whether they are invited, rather than making an account in that server itself. */
    public function isByInvitation(): bool
    {
        return $this->said === '';
    }

    /** The stack's sentence, or empty where they are invited. */
    public function said(): string
    {
        return $this->said;
    }

    /** The address the server is reached at, or none where the stack could not say it. */
    public function address(): AnAddressToHand
    {
        return $this->address;
    }
}
