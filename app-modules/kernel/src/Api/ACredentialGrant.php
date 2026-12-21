<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * A credential the operator granted a third-party plugin, another service's or the operator's own, named by the setting it is held under and never by its value.
 *
 * No value is carried, and none could be: the stack names a grant by its
 * setting, whose credential it is and the capability of the plugin's own it
 * fills. The operator's own names no service, so it cannot be shown as one's.
 */
final readonly class ACredentialGrant
{
    private function __construct(
        private APluginId $plugin,
        private string $credential,
        private Services $of,
        private string $fills,
        private AMomentAsWritten $approved,
        private Services $asks,
        private WhetherAGrantCrosses $state,
    ) {}

    /** A grant to that plugin of the credential held under that setting, for that capability; a blank setting or capability is refused. */
    public static function of(APluginId $plugin, string $credential, ServiceId $of, string $fills, AMomentAsWritten $approved): self
    {
        return self::carrying($plugin, $credential, Services::these($of), $fills, $approved);
    }

    /** A grant to that plugin of the operator's own credential held under that setting, for that capability; a blank setting or capability is refused. */
    public static function ofTheOperators(APluginId $plugin, string $credential, string $fills, AMomentAsWritten $approved): self
    {
        return self::carrying($plugin, $credential, Services::none(), $fills, $approved);
    }

    /** The same grant, carried for an ask of that service of the plugin's. */
    public function askedBy(ServiceId $asks): self
    {
        return new self($this->plugin, $this->credential, $this->of, $this->fills, $this->approved, Services::these($asks), $this->state);
    }

    /** The same grant, standing as that says: granted, or waiting for the operator to grant it. */
    public function standing(WhetherAGrantCrosses $state): self
    {
        return new self($this->plugin, $this->credential, $this->of, $this->fills, $this->approved, $this->asks, $state);
    }

    /** The plugin's service whose ask a connection carries it for, or which fills the capability the operator's own is handed for; none on a grant a secret asks. */
    public function asks(): Services
    {
        return $this->asks;
    }

    /** Whether it is granted, or waits for the operator to grant it. */
    public function state(): WhetherAGrantCrosses
    {
        return $this->state;
    }

    /** The plugin it is granted to. */
    public function plugin(): APluginId
    {
        return $this->plugin;
    }

    /** The setting the credential is held under. */
    public function credential(): string
    {
        return $this->credential;
    }

    /** Whose credential it is: a service's, or the operator's own. */
    public function whose(): WhoseCredentialItIs
    {
        return $this->of->isEmpty() ? WhoseCredentialItIs::TheOperators : WhoseCredentialItIs::AServices;
    }

    /** The service whose credential it is; none on the operator's own. */
    public function ofService(): Services
    {
        return $this->of;
    }

    /** The capability of the plugin's own it fills. */
    public function fills(): string
    {
        return $this->fills;
    }

    /** When the operator approved it, as the stack wrote it, which may name no moment. */
    public function approved(): AMomentAsWritten
    {
        return $this->approved;
    }

    /** Whether this is the same grant: the same credential to the same plugin. */
    public function isTheSameAs(self $other): bool
    {
        return $this->plugin->named() === $other->plugin->named() && $this->credential === $other->credential;
    }

    /** The grant of that service's credential, or of the operator's own where none is named. */
    private static function carrying(APluginId $plugin, string $credential, Services $of, string $fills, AMomentAsWritten $approved): self
    {
        foreach (['credential' => $credential, 'for' => $fills] as $field => $said) {
            if (trim($said) === '') {
                throw CredentialGrantSaysNothing::about($field);
            }
        }

        return new self($plugin, $credential, $of, $fills, $approved, Services::none(), WhetherAGrantCrosses::Granted);
    }
}
