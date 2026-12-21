<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * The credential a grant carries, flattened for a template: what it is called and whose it is, and never its value.
 */
final readonly class AGrantedCredentialAsShown
{
    /**
     * @param string          $called what it is called: a service's by the setting it is held under, the operator's own by the name the credentials read gives that setting
     * @param bool            $yours  whether it is the operator's own, rather than a service's
     * @param ALineToSay      $said   what it is called and whose it is, in one line
     * @param ALineToSay|null $asks   the plugin's service that asks for it or is handed it, or nothing where the grant names none
     */
    public function __construct(
        public string $called,
        public bool $yours,
        public ALineToSay $said,
        public ?ALineToSay $asks,
    ) {}
}
