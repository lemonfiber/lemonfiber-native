<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function is_array;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Sdk\Api\Fields\SettingsField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SettingsAreUnreadable;
use Modules\Sdk\Api\WireField;

use function trim;

/**
 * What the proofs owed the services a settings act started came to, as `entered` and `change` both carry it: each proof asked, each service stopped again or left running, and why they could not be asked.
 *
 * Refused with {@see SettingsAreUnreadable}, by the path of what cannot be
 * read, where any part of it cannot.
 */
final readonly class TheProofsOwedRead
{
    /**
     * What the act's proofs came to.
     *
     * @param array<mixed> $act the `entered` or `change` table
     * @param string       $at  where that table sits
     */
    public static function in(array $act, string $at): WhatTheProofsOwedCameTo
    {
        return WhatTheProofsOwedCameTo::said(
            self::proved($act, APath::beneath($at, SettingsField::Proved->value)),
            SettingsRows::services(Required::rows($act, WireField::Stopped, SettingsAreUnreadable::missing(APath::beneath($at, WireField::Stopped->value))), APath::beneath($at, WireField::Stopped->value)),
            self::unstopped($act, APath::beneath($at, SettingsField::Unstopped->value)),
            trim(Optional::text($act, SettingsField::Unasked, SettingsAreUnreadable::missing(APath::beneath($at, SettingsField::Unasked->value)))),
        );
    }

    /** @param array<mixed> $act */
    private static function proved(array $act, string $where): TheProofs
    {
        $found = [];

        foreach (SettingsRows::listed(Required::rows($act, SettingsField::Proved, SettingsAreUnreadable::missing($where)), $where) as $position => $row) {
            $found[] = self::proof($row, APath::beneath($where, $position));
        }

        return TheProofs::these(...$found);
    }

    private static function proof(mixed $row, string $where): AProof
    {
        if (! is_array($row)) {
            throw SettingsAreUnreadable::missing($where);
        }

        $proof = WhatAProofsVerdictWas::proof(
            $row,
            static fn(NamesAWireField $field): SettingsAreUnreadable => SettingsAreUnreadable::missing(APath::beneath($where, $field->value)),
            static fn(string $said): SettingsAreUnreadable => SettingsAreUnreadable::word(
                APath::beneath(APath::beneath($where, WireField::CameTo->value), WireField::Outcome->value),
                $said,
                ...self::outcomes(),
            ),
        );
        $of = trim(Optional::text($row, WireField::Of, SettingsAreUnreadable::missing(APath::beneath($where, WireField::Of->value))));

        return $of === '' ? $proof : $proof->askedOf(ServiceId::called($of));
    }

    /** @param array<mixed> $act */
    private static function unstopped(array $act, string $where): TheServicesLeftRunning
    {
        $found = [];

        foreach (SettingsRows::listed(Required::rows($act, SettingsField::Unstopped, SettingsAreUnreadable::missing($where)), $where) as $position => $row) {
            $at = APath::beneath($where, $position);

            if (! is_array($row)) {
                throw SettingsAreUnreadable::missing($at);
            }

            $found[] = AServiceLeftRunning::said(
                ServiceId::called(Required::text($row, WireField::Service, SettingsAreUnreadable::missing(APath::beneath($at, WireField::Service->value)))),
                Required::text($row, WireField::Because, SettingsAreUnreadable::missing(APath::beneath($at, WireField::Because->value))),
            );
        }

        return TheServicesLeftRunning::these(...$found);
    }

    /**
     * Every outcome a proof asked can come to.
     *
     * @return list<string>
     */
    private static function outcomes(): array
    {
        $found = [];

        foreach (WhatAProofSays::cases() as $says) {
            if ($says !== WhatAProofSays::NotAsked) {
                $found[] = $says->value;
            }
        }

        return $found;
    }
}
