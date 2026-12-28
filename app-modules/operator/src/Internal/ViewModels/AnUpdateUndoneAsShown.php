<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** An update of a plugin that is undone, or would be, flattened for a template in the tense it is told in. */
final readonly class AnUpdateUndoneAsShown
{
    /**
     * @param string                        $said     the catalogue key naming `:plugin`, `:from` and `:to`
     * @param string                        $plugin   the plugin
     * @param string                        $from     the version it goes back from
     * @param string                        $to       the version it goes back to
     * @param list<AServiceGoingBackAsShown> $services what becomes of the data of each service
     */
    public function __construct(
        public string $said,
        public string $plugin,
        public string $from,
        public string $to,
        public array $services,
    ) {}
}
