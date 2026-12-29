<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One move in place, or one plugin update, flattened to a row. */
final readonly class AMoveInPlaceAsShown
{
    /**
     * @param string                    $said             the catalogue key the row is said with, naming `:plugin`, and `:service` for a move or `:from` for an update
     * @param string                    $service          the stack's own service
     * @param string                    $plugin           the plugin that takes, or would take, its place, or that is updated
     * @param bool                      $owesAReason      whether it was not taken, so the row says why
     * @param string                    $because          why it was not taken, in the stack's words, or empty where it gave none
     * @param string                    $from             the version an update replaces, or empty for a move
     * @param string                    $heading          the catalogue key for what the row opens, or empty where it follows one of its kind
     * @param string                    $cameWith         the lemonfiber release the replaced copy came with, or empty where the stack named none
     * @param string                    $withdrawnBecause why the replaced copy was withdrawn, in the stack's words, or empty where it was not
     * @param list<AVersionStepAsShown> $steps            each service the update moves to another version
     * @param list<string>              $stopsOnceMore    each service of its own an update stops once more after the backup
     */
    public function __construct(
        public string $said,
        public string $service,
        public string $plugin,
        public bool $owesAReason,
        public string $because,
        public string $from = '',
        public string $heading = '',
        public string $cameWith = '',
        public string $withdrawnBecause = '',
        public array $steps = [],
        public array $stopsOnceMore = [],
    ) {}
}
