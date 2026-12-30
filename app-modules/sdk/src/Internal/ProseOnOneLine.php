<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function in_array;
use function is_array;
use function is_string;

use Lemonfiber\Sdk\Generated\Kind;
use Modules\Sdk\Api\Fields\TitleField;
use Modules\Sdk\Api\WireField;

use function preg_replace;
use function trim;

/**
 * Titles, programme names and descriptions, each run of spaces and line ends in them folded to one space.
 *
 * Only these fields: a path, a command or a line of a log says something with
 * its spaces and arrives as it was sent.
 */
final readonly class ProseOnOneLine
{
    /** The fields that hold prose in every answer. */
    private const array EVERYWHERE = [WireField::Title->value, TitleField::Overview->value, WireField::Series->value, WireField::Description->value];

    /** The payload of an answer of this kind, its prose folded and everything else as it was; a name is prose only where it names a channel or somebody. */
    public static function in(string $kind, mixed $data): mixed
    {
        $fields = match ($kind) {
            Kind::Channels->value, Kind::Guide->value, Kind::Title->value => [...self::EVERYWHERE, WireField::Name->value],
            default => self::EVERYWHERE,
        };

        return self::folded($data, $fields);
    }

    /** @param list<string> $fields */
    private static function folded(mixed $data, array $fields): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        $read = [];

        foreach ($data as $field => $said) {
            $read[$field] = is_string($said) && in_array($field, $fields, strict: true) ? self::onOneLine($said) : self::folded($said, $fields);
        }

        return $read;
    }

    private static function onOneLine(string $said): string
    {
        return trim((string) preg_replace('/[ \t\r\n\f\v]+/', ' ', $said));
    }
}
