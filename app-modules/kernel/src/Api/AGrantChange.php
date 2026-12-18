<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * What ending or giving one grant would come to, as the stack read it, or what it came to once it was agreed to.
 *
 * Read first: the reading names the grant and the plugin's services that read
 * the credential, which restart once it is handed over or withdrawn, and goes
 * by the name a yes quotes. Done, it says the same, and why the services did
 * not restart where they did not. Ending one also says what it leaves with the
 * plugin. The plugin stays installed either way.
 */
final readonly class AGrantChange
{
    private function __construct(
        private ChangingAGrant $how,
        private string $agreement,
        private bool $done,
        private ACredentialGrant $grant,
        private Services $restarts,
        private string $unrestarted,
        private WhatAnEndLeaves $leaves,
    ) {}

    /** The reading: nothing changed yet, under the name a yes quotes. */
    public static function read(ChangingAGrant $how, string $agreement, ACredentialGrant $grant, Services $restarts, WhatAnEndLeaves $leaves): self
    {
        return new self($how, trim($agreement), done: false, grant: $grant, restarts: $restarts, unrestarted: '', leaves: $leaves);
    }

    /** The change made, with why its services did not restart, blank where they did. */
    public static function done(ChangingAGrant $how, string $agreement, ACredentialGrant $grant, Services $restarts, string $unrestarted, WhatAnEndLeaves $leaves): self
    {
        return new self($how, trim($agreement), done: true, grant: $grant, restarts: $restarts, unrestarted: trim($unrestarted), leaves: $leaves);
    }

    public function how(): ChangingAGrant
    {
        return $this->how;
    }

    /** The name the reading goes by, which a yes quotes. */
    public function agreement(): string
    {
        return $this->agreement;
    }

    /** Whether the change was made, rather than only read. */
    public function wasDone(): bool
    {
        return $this->done;
    }

    public function grant(): ACredentialGrant
    {
        return $this->grant;
    }

    /** The plugin's services that read the credential, restarted once it is handed over or withdrawn. */
    public function restarts(): Services
    {
        return $this->restarts;
    }

    /** Why the services did not restart, blank where they did or nothing was changed. */
    public function unrestarted(): string
    {
        return $this->unrestarted;
    }

    /** What ending the grant leaves with the plugin; nothing for a grant given. */
    public function leaves(): WhatAnEndLeaves
    {
        return $this->leaves;
    }

    /** Whether this is a reading of that change to that grant, which a yes may quote. */
    public function readsAChangeOf(ChangingAGrant $how, ACredentialGrant $grant): bool
    {
        return ! $this->done && $this->how === $how && $this->agreement !== '' && $this->grant->isTheSameAs($grant);
    }
}
