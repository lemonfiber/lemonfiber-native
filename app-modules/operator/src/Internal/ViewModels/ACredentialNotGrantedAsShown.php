<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * A credential of another service the operator declined to grant a plugin, flattened for a template: named by its setting and never its value.
 */
final readonly class ACredentialNotGrantedAsShown
{
    /**
     * @param string $credential the setting the credential is held under
     * @param string $whose      the service whose credential it is
     * @param string $fills      the capability it would fill
     * @param string $asks       the plugin's service that asks for it, or empty for one a secret asks
     */
    public function __construct(
        public string $credential,
        public string $whose,
        public string $fills,
        public string $asks,
    ) {}
}
