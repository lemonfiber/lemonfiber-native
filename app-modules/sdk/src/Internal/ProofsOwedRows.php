<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;

use Modules\Kernel\Api\AProofOwed;
use Modules\Kernel\Api\TheProofsOwed;
use Modules\Sdk\Api\Fields\PluginsField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\PluginsAreUnreadable;
use Modules\Sdk\Api\WireField;

/**
 * Each proof a plugin owes, as a plugin's record and an install's reading both carry it, by the title and service its declared proof gives.
 *
 * Absent is none, as a record written before proofs were owed says. An id no
 * declared proof carries is kept by its id alone. A declared proof missing its
 * id, title or service, or an owed id that is not text, is refused.
 */
final readonly class ProofsOwedRows
{
    /** @param array<mixed> $row */
    public static function of(array $row): TheProofsOwed
    {
        if (! array_key_exists(PluginsField::Owed->value, $row)) {
            return TheProofsOwed::of();
        }

        if (! is_array($row[PluginsField::Owed->value])) {
            throw PluginsAreUnreadable::missing(PluginsField::Owed);
        }

        $declared = [...self::declared($row, PluginsField::RequestProofs), ...self::declared($row, PluginsField::RunProofs)];
        $found = [];

        foreach (InTheOrderSent::rows($row[PluginsField::Owed->value]) as $at => $proof) {
            if (! Required::isText($proof)) {
                throw PluginsAreUnreadable::entry(PluginsField::Owed, WireField::Proof, $at);
            }

            $found[] = array_key_exists($proof, $declared) ? $declared[$proof] : AProofOwed::of($proof, '', '');
        }

        return TheProofsOwed::of(...$found);
    }

    /**
     * Each proof one list declares, by its id.
     *
     * @param  array<mixed>              $row
     * @return array<string, AProofOwed>
     */
    private static function declared(array $row, PluginsField $list): array
    {
        if (! array_key_exists($list->value, $row)) {
            return [];
        }

        if (! is_array($row[$list->value])) {
            throw PluginsAreUnreadable::missing($list);
        }

        $found = [];

        foreach (InTheOrderSent::rows($row[$list->value]) as $at => $proof) {
            if (! is_array($proof)) {
                throw PluginsAreUnreadable::entry($list, WireField::Proof, $at);
            }

            $id = self::text($proof, $list, WireField::Proof, $at);
            $found[$id] = AProofOwed::of($id, self::text($proof, $list, WireField::Title, $at), self::text($proof, $list, WireField::Service, $at));
        }

        return $found;
    }

    /** @param array<mixed> $proof */
    private static function text(array $proof, PluginsField $list, NamesAWireField $field, int $at): string
    {
        return Required::text($proof, $field, PluginsAreUnreadable::entry($list, $field, $at));
    }
}
