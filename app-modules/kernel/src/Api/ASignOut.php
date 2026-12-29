<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** What a reset came to, or would come to, at one place somebody is signed in. */
final readonly class ASignOut
{
    private function __construct(private WhereASessionStands $place, private HowASignOutWent $went, private string $said) {}

    /** At that place, how it went and the stack's sentence about it; a blank sentence is refused. */
    public static function at(WhereASessionStands $place, HowASignOutWent $went, string $said): self
    {
        if (trim($said) === '') {
            throw InvitationSaysNothing::about('signed_out');
        }

        return new self($place, $went, $said);
    }

    public function place(): WhereASessionStands
    {
        return $this->place;
    }

    public function went(): HowASignOutWent
    {
        return $this->went;
    }

    /** The stack's sentence about it. */
    public function said(): string
    {
        return $this->said;
    }
}
