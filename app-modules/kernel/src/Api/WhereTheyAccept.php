<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** Where an invitation is accepted: here, or at a host outside the stack that holds the account they have there. */
final readonly class WhereTheyAccept
{
    private function __construct(private string $host, private bool $wasSharedBefore) {}

    /** Here, where they choose a password. */
    public static function here(): self
    {
        return new self('', wasSharedBefore: false);
    }

    /** At that host, with the account they have there; a blank host is refused. */
    public static function at(string $host, bool $wasSharedBefore): self
    {
        if (trim($host) === '') {
            throw InvitationSaysNothing::about('own_account');
        }

        return new self($host, $wasSharedBefore);
    }

    public function isElsewhere(): bool
    {
        return $this->host !== '';
    }

    /** The host as the stack named it, or empty where they accept here. */
    public function host(): string
    {
        return $this->host;
    }

    /** Whether the media server was shared with them already, and not by lemonfiber. */
    public function wasSharedBefore(): bool
    {
        return $this->wasSharedBefore;
    }
}
