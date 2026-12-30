<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function is_array;

use Modules\Kernel\Api\AnAdapterWritingItsUpstream;
use Modules\Sdk\Api\Fields\PluginsField;
use Modules\Sdk\Api\FirstStartWireField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\PluginsAreUnreadable;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireMoment;

/**
 * Every adapter an install would have write the files of the service it fronts, as the install's account carries them.
 */
final readonly class SharingRows
{
    /**
     * Each one, in the stack's order.
     *
     * @param  array<mixed>                      $install
     * @return list<AnAdapterWritingItsUpstream>
     */
    public static function in(array $install): array
    {
        $found = [];

        foreach (InTheOrderSent::rows(Required::rows($install, PluginsField::Sharing, PluginsAreUnreadable::missing(PluginsField::Sharing))) as $position => $row) {
            if (! is_array($row)) {
                throw PluginsAreUnreadable::entry(PluginsField::Sharing, FirstStartWireField::Adapter, $position);
            }

            $found[] = AnAdapterWritingItsUpstream::by(
                self::text($row, FirstStartWireField::Adapter, $position),
                self::text($row, WireField::Upstream, $position),
                self::text($row, WireMoment::At, $position),
            );
        }

        return $found;
    }

    /** @param array<mixed> $row */
    private static function text(array $row, NamesAWireField $field, int $position): string
    {
        return Required::text($row, $field, PluginsAreUnreadable::entry(PluginsField::Sharing, $field, $position));
    }
}
