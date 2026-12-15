<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What the cross-seeding screen draws: how the reading went, where it stands, the tool, its proof, the torrent client's credential, each indexer's, the last pass, each decision's matches, and what asking a pass came to.
 */
final readonly class CrossSeedingAsShown
{
    /**
     * @param list<ACredentialTakenAsShown> $indexers
     * @param list<AMatchGroupAsShown> $groups
     */
    public function __construct(
        public HowTheReadingWent $went,
        public string $stateSaid,
        public string $tone,
        public string $tool,
        public ?ItsProofAsShown $proof,
        public ACredentialTakenAsShown $client,
        public array $indexers,
        public APassAsShown $pass,
        public array $groups,
        public ASearchAskedAsShown $searched,
    ) {}
}
