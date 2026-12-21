<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;

use Lemonfiber\Sdk\Concealed;
use Modules\Sdk\Api\NamesAWireField;

/**
 * One field the contract marks secret, as the SDK hands it over: as itself, or as its `Concealed`.
 *
 * Revealed for the reader that turns it into the value the app holds, and for
 * nothing else: the field alone, as a table of that one field, so the reader
 * keeps its own rules for what it accepts.
 */
final readonly class Revealed
{
    /**
     * The field as a table of its own, revealed, or an empty table where the payload does not hold it.
     *
     * @param  array<mixed>         $table
     * @return array<string, mixed>
     */
    public static function field(array $table, NamesAWireField $field): array
    {
        return array_key_exists($field->value, $table) ? [$field->value => Concealed::revealed($table[$field->value])] : [];
    }
}
