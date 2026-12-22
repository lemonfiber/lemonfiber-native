<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * A grant an act ended or would end, flattened for a template: named and never shown by its value, with what ending it leaves with the plugin.
 */
final readonly class AGrantEndedAsShown
{
    /**
     * @param AGrantedCredentialAsShown $carries the credential it carried and whose it is
     * @param string                    $plugin  the plugin it was granted to
     * @param string                    $fills   the capability it filled
     * @param AnEndAsShown              $leaves  what ending it leaves with the plugin
     */
    public function __construct(
        public AGrantedCredentialAsShown $carries,
        public string $plugin,
        public string $fills,
        public AnEndAsShown $leaves,
    ) {}
}
