<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;

use function sprintf;

/**
 * The `dashboard` envelope's health summary did not hold what the contract says it holds.
 *
 * Refused whole rather than salvaged. The summary is the line an operator
 * trusts without reading further, and one read with a field missing reads as
 * a stack with less wrong with it than the core said.
 */
final class SummaryIsUnreadable extends InvalidArgumentException
{
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf(
            'The dashboard envelope has no readable `%s` in its health summary. Every summary the contract describes carries one, so this answer did not come from a lemonfiber of a version this app can read.',
            $field->value,
        ));
    }

    public static function inItem(int $position, NamesAWireField $field): self
    {
        return new self(sprintf(
            'Affected item %d in the health summary has no readable `%s`. A summary with an item this app cannot read is refused rather than shown one item short.',
            $position,
            $field->value,
        ));
    }



    public static function noStopped(): self
    {
        return new self('The dashboard envelope has no readable `stuck` list. Every dashboard the contract describes carries one, empty where nothing has stopped, so a missing one is not the same as nothing stopped.');
    }

    public static function inStopped(int $position, NamesAWireField $field): self
    {
        return new self(sprintf(
            'Stopped row %d on the dashboard has no readable `%s`. A queue with a row this app cannot read is refused rather than shown one row short.',
            $position,
            $field->value,
        ));
    }

}
