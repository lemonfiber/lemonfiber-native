<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Cross-seeding as the stack answers it: where it stands, the tool, its proof, the torrent client's credential, each indexer's, the last pass, each item it matched, and what asking a pass came to.
 */
final readonly class TheCrossSeeding
{
    private function __construct(
        private WhereCrossSeedingStands $stands,
        private string $tool,
        private ItsProof $proof,
        private HowACredentialStands $client,
        private TheNamedCredentials $indexers,
        private TheLastPass $pass,
        private TheMatchedItems $items,
        private ASearchAsked $searched,
        private bool $rehearsed,
    ) {}

    /** What the stack answered, with no pass asked. */
    public static function reported(
        WhereCrossSeedingStands $stands,
        string $tool,
        ItsProof $proof,
        HowACredentialStands $client,
        TheNamedCredentials $indexers,
        TheLastPass $pass,
        TheMatchedItems $items,
    ): self {
        return new self($stands, $tool, $proof, $client, $indexers, $pass, $items, ASearchAsked::notAsked(), rehearsed: false);
    }

    /** The same answer, with what asking a pass came to and whether it was a rehearsal. */
    public function asked(ASearchAsked $searched, bool $rehearsed): self
    {
        return new self($this->stands, $this->tool, $this->proof, $this->client, $this->indexers, $this->pass, $this->items, $searched, $rehearsed);
    }

    public function stands(): WhereCrossSeedingStands
    {
        return $this->stands;
    }

    /** The tool, by the service id it runs under. */
    public function tool(): string
    {
        return $this->tool;
    }

    public function proof(): ItsProof
    {
        return $this->proof;
    }

    /** Whether the torrent client takes the tool's credential; while it does not, nothing is added. */
    public function client(): HowACredentialStands
    {
        return $this->client;
    }

    public function indexers(): TheNamedCredentials
    {
        return $this->indexers;
    }

    /** The last pass, or the one running, or that none has run. */
    public function pass(): TheLastPass
    {
        return $this->pass;
    }

    public function items(): TheMatchedItems
    {
        return $this->items;
    }

    /** What asking a pass came to, or that none was asked. */
    public function searched(): ASearchAsked
    {
        return $this->searched;
    }

    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
