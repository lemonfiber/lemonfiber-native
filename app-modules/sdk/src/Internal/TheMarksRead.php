<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function array_map;
use function is_array;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceMark;
use Modules\Kernel\Api\HowAMarkedServiceStands;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheMarksOnServices;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Sdk\Api\Fields\StatusField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\PluginWireField;
use Modules\Sdk\Api\RosterIsUnreadable;
use Modules\Sdk\Api\WireField;

use function trim;

/**
 * Every mark the stack keeps on a service because a proof owed it did not hold, as the `status` envelope's `marked` carries it.
 *
 * A mark's `proofs` and a service left running's `because` reach the operator
 * alone: where either is absent or null it is read as held back, never as no
 * proof having failed. Refused with {@see RosterIsUnreadable}, by the path of
 * what cannot be read, where any part of it cannot.
 */
final readonly class TheMarksRead
{
    /**
     * Every mark, in the stack's order.
     *
     * @param array<mixed> $data the `status` payload
     */
    public static function in(array $data): TheMarksOnServices
    {
        $where = StatusField::Marked->value;
        $found = [];

        foreach (InTheOrderSent::rows(Required::rows($data, StatusField::Marked, RosterIsUnreadable::at($where))) as $position => $row) {
            $found[] = self::mark($row, APath::beneath($where, $position));
        }

        return TheMarksOnServices::these(...$found);
    }

    private static function mark(mixed $row, string $where): AServiceMark
    {
        if (! is_array($row)) {
            throw RosterIsUnreadable::at($where);
        }

        $service = ServiceId::called(Required::text($row, WireField::Service, RosterIsUnreadable::at(APath::beneath($where, WireField::Service->value))));
        $stands = APath::beneath($where, WireField::Stands->value);

        if (! array_key_exists(WireField::Stands->value, $row) || ! is_array($row[WireField::Stands->value])) {
            throw RosterIsUnreadable::at($stands);
        }

        $standing = $row[WireField::Stands->value];
        $is = Required::text($standing, StatusField::Is, RosterIsUnreadable::at(APath::beneath($stands, StatusField::Is->value)));
        $proofs = self::proofs($row, APath::beneath($where, PluginWireField::Proofs->value));
        $mark = match (HowAMarkedServiceStands::tryFrom($is)) {
            HowAMarkedServiceStands::StoppedAgain => AServiceMark::stoppedAgain($service),
            HowAMarkedServiceStands::LeftRunning => AServiceMark::leftRunning(
                $service,
                trim(Optional::text($standing, WireField::Because, RosterIsUnreadable::at(APath::beneath($stands, WireField::Because->value)))),
            ),
            null => throw RosterIsUnreadable::word(APath::beneath($stands, StatusField::Is->value), $is, ...array_map(static fn(HowAMarkedServiceStands $stands): string => $stands->value, HowAMarkedServiceStands::cases())),
        };

        return $proofs instanceof TheProofs ? $mark->naming($proofs) : $mark;
    }

    /**
     * The proofs a mark names, or null where the stack held them back.
     *
     * @param array<mixed> $row
     */
    private static function proofs(array $row, string $where): ?TheProofs
    {
        if (! array_key_exists(PluginWireField::Proofs->value, $row) || $row[PluginWireField::Proofs->value] === null) {
            return null;
        }

        if (! is_array($row[PluginWireField::Proofs->value])) {
            throw RosterIsUnreadable::at($where);
        }

        $found = [];

        foreach (InTheOrderSent::rows($row[PluginWireField::Proofs->value]) as $position => $proof) {
            $found[] = self::proof($proof, APath::beneath($where, $position));
        }

        return TheProofs::these(...$found);
    }

    private static function proof(mixed $row, string $where): AProof
    {
        if (! is_array($row)) {
            throw RosterIsUnreadable::at($where);
        }

        $cameTo = WhatAProofsVerdictWas::cameTo(
            $row,
            static fn(NamesAWireField $field): RosterIsUnreadable => RosterIsUnreadable::at(APath::beneath($field === WireField::CameTo ? $where : APath::beneath($where, WireField::CameTo->value), $field->value)),
            static fn(string $said): RosterIsUnreadable => RosterIsUnreadable::word(
                APath::beneath(APath::beneath($where, WireField::CameTo->value), WireField::Outcome->value),
                $said,
                ...WhatAProofsVerdictWas::outcomes(),
            ),
        );

        if ($cameTo->says() === WhatAProofSays::NotAsked) {
            throw RosterIsUnreadable::at(APath::beneath($where, WireField::CameTo->value));
        }

        return AProof::marked(
            Required::text($row, WireField::Proof, RosterIsUnreadable::at(APath::beneath($where, WireField::Proof->value))),
            Required::text($row, PluginWireField::Establishes, RosterIsUnreadable::at(APath::beneath($where, PluginWireField::Establishes->value))),
            $cameTo,
        )->askedOf(ServiceId::called(Required::text($row, WireField::Of, RosterIsUnreadable::at(APath::beneath($where, WireField::Of->value)))));
    }
}
