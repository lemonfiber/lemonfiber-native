<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * A credential, another service's or the operator's own, the operator declined to grant a plugin, flattened for a template: named and never shown by its value.
 */
final readonly class ACredentialNotGrantedAsShown
{
    /**
     * @param AGrantedCredentialAsShown $carries the credential and whose it is
     * @param string                    $fills   the capability it would fill
     */
    public function __construct(
        public AGrantedCredentialAsShown $carries,
        public string $fills,
    ) {}
}
