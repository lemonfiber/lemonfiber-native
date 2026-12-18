<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;
use function trim;

/**
 * One grant of a credential to a plugin, by the name the stack gives it: the setting the credential is held under, then the plugin, as `<setting>@<plugin>`.
 *
 * Its own type rather than text, so a grant and a service name cannot be
 * handed to each other's routes.
 */
final readonly class AGrantNamed implements WhatAScreenIsAbout
{
    private function __construct(private string $named) {}

    /** That grant's name. */
    public static function of(ACredentialGrant $grant): self
    {
        return new self(sprintf('%s@%s', $grant->credential(), $grant->plugin()->named()));
    }

    /** A grant by the name a path carried; a blank one is refused. */
    public static function called(string $named): self
    {
        if (trim($named) === '') {
            throw CredentialGrantSaysNothing::about('name');
        }

        return new self($named);
    }

    /** Whether this names that grant. */
    public function names(ACredentialGrant $grant): bool
    {
        return self::of($grant)->named === $this->named;
    }

    public function namedInAPath(): string
    {
        return $this->named;
    }
}
