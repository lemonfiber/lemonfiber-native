<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * A value to enter for a secret a service held back waits for: the secret, by its name, and the value, as a credential spent on the one exchange that enters it.
 *
 * Never kept past that exchange: what holds it cannot be serialized, and a
 * debugger is shown that a value is there, never the value.
 */
final readonly class ASecretToEnter
{
    private function __construct(private string $secret, private Credential $value) {}

    /** The secret by its name, as the settings read and a service held back name it, with the value to enter; a blank name is refused. */
    public static function named(string $secret, Credential $value): self
    {
        if (trim($secret) === '') {
            throw SettingSaysNothing::about('secret');
        }

        return new self(trim($secret), $value);
    }

    /** The secret, by its name. */
    public function secret(): string
    {
        return $this->secret;
    }

    /** The value, once, for the one exchange that enters it. */
    public function forTheExchange(): string
    {
        return $this->value->forTheExchange();
    }
}
