<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What undoing an update of a plugin does with the data of one of its services: back to a moment, with the household's accounts or without, or left as it is. */
final readonly class AServiceGoingBack
{
    private function __construct(private ServiceId $service, private WhenItSays $backTo, private bool $accounts) {}

    /** The service, and the moment its data goes back to, or unsaid where it stays as it is. */
    public static function to(ServiceId $service, WhenItSays $moment): self
    {
        return new self($service, $moment, accounts: false);
    }

    /** The same service, whose data holds the household's accounts. */
    public function holdingTheAccounts(): self
    {
        return new self($this->service, $this->backTo, accounts: true);
    }

    /** The service. */
    public function service(): ServiceId
    {
        return $this->service;
    }

    /** The moment its data goes back to, or unsaid where it stays as it is. */
    public function backTo(): WhenItSays
    {
        return $this->backTo;
    }

    /** Whether the household's accounts, passwords and limits go back with it. */
    public function takesTheAccountsBack(): bool
    {
        return $this->accounts && $this->backTo->isSaid();
    }
}
