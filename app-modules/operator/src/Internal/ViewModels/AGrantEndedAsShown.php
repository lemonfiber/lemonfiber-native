<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * A grant an act ended or would end, flattened for a template: named by its setting and never its value, with what ending it leaves with the plugin.
 */
final readonly class AGrantEndedAsShown
{
    /**
     * @param string       $credential the setting the credential is held under
     * @param string       $whose      the service whose credential it is
     * @param string       $plugin     the plugin it was granted to
     * @param string       $fills      the capability it filled
     * @param AnEndAsShown $leaves     what ending it leaves with the plugin
     */
    public function __construct(
        public string $credential,
        public string $whose,
        public string $plugin,
        public string $fills,
        public AnEndAsShown $leaves,
    ) {}
}
