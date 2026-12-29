<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * What entering a secret came to, never with its value: the secret, whose it is, whether a value is held, what entering it reaches, and every setting and secret after it.
 */
final readonly class TheSecretAsEntered
{
    private function __construct(
        private string $secret,
        private WhoseASettingIs $whose,
        private bool $held,
        private WhatTheChangeReaches $reaches,
        private TheServicesSettings $settings,
        private WhatFollowedTheAct $followed,
    ) {}

    /** As the stack wrote it; a blank name is refused. */
    public static function said(string $secret, WhoseASettingIs $whose, bool $held, WhatTheChangeReaches $reaches, TheServicesSettings $settings): self
    {
        if (trim($secret) === '') {
            throw SettingSaysNothing::about('secret');
        }

        return new self(trim($secret), $whose, $held, $reaches, $settings, WhatFollowedTheAct::nothing());
    }

    /** The same, with what entering it did beside itself. */
    public function followedBy(WhatFollowedTheAct $followed): self
    {
        return new self($this->secret, $this->whose, $this->held, $this->reaches, $this->settings, $followed);
    }

    /** What entering it did beside itself. */
    public function followed(): WhatFollowedTheAct
    {
        return $this->followed;
    }

    /** The secret, by its name. */
    public function secret(): string
    {
        return $this->secret;
    }

    /** Whose it is. */
    public function whose(): WhoseASettingIs
    {
        return $this->whose;
    }

    /** Whether a value is held now. */
    public function isHeld(): bool
    {
        return $this->held;
    }

    /** The services entering it restarted and started, those left held back, and why a restart did not happen. */
    public function reaches(): WhatTheChangeReaches
    {
        return $this->reaches;
    }

    /** Every setting and secret after it was entered. */
    public function settings(): TheServicesSettings
    {
        return $this->settings;
    }
}
