<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What the announces screen draws: how the reading went, where it stands, the watcher, its proof, each channel, each filter, each match held, the lines left unparsed, each destination's credential, and what a reload or a replay came to.
 */
final readonly class TheAnnouncesAsShown
{
    /**
     * @param list<AChannelAsShown>    $channels
     * @param list<AnAnnounceFilterAsShown>     $filters
     * @param list<AHeldMatchAsShown>  $held
     * @param list<ACredentialTakenAsShown> $destinations
     * @param list<string>             $trackers
     */
    public function __construct(
        public HowTheReadingWent $went,
        public string $stateSaid,
        public string $tone,
        public string $watcher,
        public ?ItsProofAsShown $proof,
        public array $channels,
        public array $filters,
        public array $held,
        public int $unparsed,
        public array $destinations,
        public AReloadAsShown $reloaded,
        public AReplayAsShown $replayed,
        public array $trackers,
    ) {}
}
