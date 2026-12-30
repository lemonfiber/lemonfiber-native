<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;

use Closure;
use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AConnection;
use Modules\Kernel\Api\HowAConnectionEnded;
use Modules\Kernel\Api\HowSeriousAConnectionIs;
use Modules\Kernel\Api\WhatItWouldBreak;
use Modules\Kernel\Api\WhereAConnectionStands;
use Modules\Sdk\Api\ConnectionWireField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;

/**
 * Each connection a list carries, as a wiring run's connection is read wherever it sits: a run's wirings, a first start's claims, or what a reset could not put back.
 *
 * **Each state is read with what it carries**, and a word outside the
 * states is read as one this app has no word for, never as the nearest: a
 * failure read as wired is the one mistake a wiring report exists to prevent.
 * Anything else that cannot be read is refused in the words of the envelope it
 * sits in.
 */
final readonly class TheConnectionsSent
{
    /**
     * Every connection, in the stack's order.
     *
     * @param  list<mixed>                                             $rows
     * @param  Closure(int, NamesAWireField): InvalidArgumentException $unreadable a field of the entry at that position that cannot be read
     * @return list<AConnection>
     */
    public static function in(array $rows, Closure $unreadable): array
    {
        $found = [];

        foreach ($rows as $position => $row) {
            if (! is_array($row)) {
                throw $unreadable($position, ConnectionWireField::Connection);
            }

            $found[] = AConnection::of(
                Required::text($row, ConnectionWireField::Connection, $unreadable($position, ConnectionWireField::Connection)),
                self::breaks(self::table($row, WireField::Severity, $unreadable($position, WireField::Severity)), static fn(NamesAWireField $field): InvalidArgumentException => $unreadable($position, $field)),
                self::ended(self::table($row, WireField::State, $unreadable($position, WireField::State)), static fn(NamesAWireField $field): InvalidArgumentException => $unreadable($position, $field)),
            );
        }

        return $found;
    }

    /**
     * How serious one connection's outcome is; a warning with what breaks and what would put it right.
     *
     * @param array<mixed>                                       $severity
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    private static function breaks(array $severity, Closure $unreadable): WhatItWouldBreak
    {
        $said = TheWord::in(HowSeriousAConnectionIs::tryFrom(Required::text($severity, WireField::Severity, $unreadable(WireField::Severity))), HowSeriousAConnectionIs::Something);

        return match ($said) {
            HowSeriousAConnectionIs::Informational, HowSeriousAConnectionIs::Something => WhatItWouldBreak::nothing(),
            HowSeriousAConnectionIs::Warning => WhatItWouldBreak::warning(
                Required::text($severity, ConnectionWireField::Breakage, $unreadable(ConnectionWireField::Breakage)),
                Required::text($severity, ConnectionWireField::Remediation, $unreadable(ConnectionWireField::Remediation)),
            ),
        };
    }

    /**
     * How one connection turned out, with what its state carries.
     *
     * @param array<mixed>                                       $state
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    private static function ended(array $state, Closure $unreadable): HowAConnectionEnded
    {
        $said = TheWord::in(WhereAConnectionStands::tryFrom(Required::text($state, WireField::State, $unreadable(WireField::State))), WhereAConnectionStands::Something);

        return match ($said) {
            WhereAConnectionStands::Conflicted => HowAConnectionEnded::conflicted(
                Required::text($state, WireField::Ours, $unreadable(WireField::Ours)),
                self::optional($state, ConnectionWireField::Yours, $unreadable),
            ),
            WhereAConnectionStands::WouldWire => HowAConnectionEnded::wouldWire(
                self::optional($state, WireField::Ours, $unreadable),
                self::optional($state, ConnectionWireField::Yours, $unreadable),
            ),
            WhereAConnectionStands::Restarted => HowAConnectionEnded::restarted(self::optional($state, WireField::Left, $unreadable)),
            WhereAConnectionStands::Observed,
            WhereAConnectionStands::Unmatched,
            WhereAConnectionStands::LeftOff,
            WhereAConnectionStands::Skipped,
            WhereAConnectionStands::Refused => HowAConnectionEnded::because(
                $said,
                Required::text($state, WireField::Reason, $unreadable(WireField::Reason)),
            ),
            WhereAConnectionStands::NotGranted => HowAConnectionEnded::notGranted(
                Required::text($state, WireField::Credential, $unreadable(WireField::Credential)),
                Required::text($state, ConnectionWireField::Cure, $unreadable(ConnectionWireField::Cure)),
            ),
            WhereAConnectionStands::Failed => HowAConnectionEnded::failed(
                Required::text($state, WireField::Detail, $unreadable(WireField::Detail)),
            ),
            WhereAConnectionStands::Wired,
            WhereAConnectionStands::AlreadyWired,
            WhereAConnectionStands::Drifted,
            WhereAConnectionStands::Stale,
            WhereAConnectionStands::Adopted,
            WhereAConnectionStands::Unmanaged,
            WhereAConnectionStands::WouldAdopt,
            WhereAConnectionStands::Kept,
            WhereAConnectionStands::TakenBack,
            WhereAConnectionStands::WouldTakeBack,
            WhereAConnectionStands::Something => HowAConnectionEnded::plainly($said),
        };
    }

    /**
     * A table one connection carries, refused where it is not one.
     *
     * @param  array<mixed> $row
     * @return array<mixed>
     */
    private static function table(array $row, NamesAWireField $field, InvalidArgumentException $refused): array
    {
        if (! array_key_exists($field->value, $row) || ! is_array($row[$field->value])) {
            throw $refused;
        }

        return $row[$field->value];
    }

    /**
     * A value the stack may leave out, as `''` where it did.
     *
     * Absent and null are the stack not saying, which the contract allows. A
     * value that is there and is not text with something in it is refused
     * rather than read as either.
     *
     * @param array<mixed>                                       $state
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    private static function optional(array $state, NamesAWireField $field, Closure $unreadable): string
    {
        if (! array_key_exists($field->value, $state) || $state[$field->value] === null) {
            return '';
        }

        $said = $state[$field->value];

        if (! Required::isText($said)) {
            throw $unreadable($field);
        }

        return $said;
    }
}
