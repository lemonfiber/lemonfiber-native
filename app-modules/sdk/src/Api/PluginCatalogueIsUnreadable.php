<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;

use function sprintf;

final class PluginCatalogueIsUnreadable extends InvalidArgumentException
{
    /** A field it needs is missing or not what the contract says, named by its path. */
    public static function missing(string $path): self
    {
        return new self(sprintf(
            'The plugin-catalogue envelope has no readable `%s`. This answer did not come from a lemonfiber of a version this app can read.',
            $path,
        ));
    }
}
