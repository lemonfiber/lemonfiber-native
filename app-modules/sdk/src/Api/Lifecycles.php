<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function count;
use function is_array;
use function is_string;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\LifecycleEnvelope;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\APortHeld;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowTheCommandEnded;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\TheCommandLine;
use Modules\Kernel\Api\ThePortsHeld;
use Modules\Kernel\Api\TheServicesLeftOut;
use Modules\Kernel\Api\WhatElseAVerbSaid;
use Modules\Kernel\Api\WhatTheVerbCameTo;
use Modules\Kernel\Api\WhereAServiceEndedUp;
use Modules\Kernel\Api\WhereTheServicesEndedUp;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Sdk\Api\Fields\LifecycleField;
use Modules\Sdk\Internal\InstallsOfferedSent;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\MovesInPlaceSent;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\StackEditsSent;
use Modules\Sdk\Internal\TheProofsOwedRead;
use Modules\Sdk\Internal\TheServicesThatDidNotStayUpSent;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\WhatAVerbLeftSent;
use Modules\Sdk\Internal\WhatFollowedSent;
use Modules\Sdk\Internal\WhatWasLeftOut;
use Modules\Sdk\Internal\Wire;
use Throwable;

use function trim;

/**
 * The `lifecycle` envelope, as what a start, a stop or a restart came to.
 *
 * Whether it was a rehearsal, where each service it waited for ended up, what
 * the plan left out and the ports it found held are required, as is the
 * command of a verb that ran; a start the stack declined ran nothing, so its
 * command is not read. Every entry must be what the contract says; anything
 * else is refused with {@see LifecycleIsUnreadable}, never defaulted. The
 * condition and the reason a start was declined are the contract's to leave
 * out, and are read only where it sent them. The ports found held default to
 * none, which is the contract's own default for a verb that starts nothing.
 */
final readonly class Lifecycles
{
    /** The exit status of a command that succeeded. */
    private const int SUCCEEDED = 0;

    /**
     * What the verb came to, in the order the stack gave it.
     *
     * @param Envelope<mixed> $envelope the `lifecycle` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): WhatTheVerbCameTo
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data)) {
            throw LifecycleIsUnreadable::missing(WireField::Data);
        }

        $was = WhetherItWasRehearsed::said(Required::flag($data, WireField::Rehearsed, LifecycleIsUnreadable::missing(WireField::Rehearsed)));
        $services = WhereTheServicesEndedUp::of(...self::services($data));
        $leftOut = self::leftOut(Required::rows($data, WireField::Plan, LifecycleIsUnreadable::missing(WireField::Plan)));
        $portsHeld = ThePortsHeld::of(...self::portsHeld($data));
        $edits = StackEditsSent::in($data, WireField::StackEdits);

        $else = self::elseSaid($data);

        $report = match (true) {
            self::carries($data, WireField::Held) => WhatTheVerbCameTo::declined($was, $services, $leftOut, $portsHeld, Required::text($data, WireField::Held, LifecycleIsUnreadable::missing(WireField::Held)), $edits),
            count($else->installs()) > 0 && self::ranNothing($data) => WhatTheVerbCameTo::unstarted($was, $services, $leftOut, $portsHeld, $edits),
            default => WhatTheVerbCameTo::reported($was, $services, $leftOut, $portsHeld, $edits, self::command($data), self::ended($data, $was)),
        };

        return self::condition($data, $report)
            ->offering(AnOffer::named(Optional::text($data, WireField::Offer, LifecycleIsUnreadable::missing(WireField::Offer))))
            ->naming(MovesInPlaceSent::offered($data, LifecycleIsUnreadable::missing(WireField::Moves)))
            ->saying($else);
    }

    /**
     * What the report says beside the verb, with what it came to for each service it started for the first time and what it left as it was.
     *
     * @param array<mixed> $data
     */
    private static function elseSaid(array $data): WhatElseAVerbSaid
    {
        $unrendered = [];

        foreach (self::listedOrNone($data, LifecycleField::Unrendered) as $position => $service) {
            $unrendered[] = is_string($service) && Required::isText($service) ? $service : throw LifecycleIsUnreadable::entry(LifecycleField::Unrendered, $position);
        }

        return WhatElseAVerbSaid::these(
            WhatFollowedSent::in($data, LifecycleIsUnreadable::missing(PluginWireField::Guards), LifecycleIsUnreadable::missing(WireAftermath::Unsettled)),
            InstallsOfferedSent::in($data),
            PluginLines::under(LifecycleField::Unrendered->value, ...$unrendered),
            Optional::text($data, LifecycleField::Rendering, LifecycleIsUnreadable::missing(LifecycleField::Rendering)),
        )->proving(TheProofsOwedRead::ifSaid($data, '', static fn(string $where): LifecycleIsUnreadable => LifecycleIsUnreadable::at($where), static fn(string $where, string $said, string ...$accepted): LifecycleIsUnreadable => LifecycleIsUnreadable::word($where, $said, ...$accepted)))->leaving(WhatAVerbLeftSent::in($data))->losing(TheServicesThatDidNotStayUpSent::in($data, LifecycleIsUnreadable::missing(StateWireField::Down)));
    }

    /**
     * A list the stack may leave out, which is none.
     *
     * @param  array<mixed> $data
     * @return list<mixed>
     */
    private static function listedOrNone(array $data, NamesAWireField $list): array
    {
        return self::carries($data, $list) ? InTheOrderSent::rows(Required::rows($data, $list, LifecycleIsUnreadable::missing($list))) : [];
    }

    /**
     * How the command ended: any status but zero is a failure, a process a signal ended without one included, and a rehearsal ran nothing.
     *
     * @param array<mixed> $data
     */
    private static function ended(array $data, WhetherItWasRehearsed $was): HowTheCommandEnded
    {
        $status = Optional::number($data, LifecycleField::Status, LifecycleIsUnreadable::missing(LifecycleField::Status));

        return $was === WhetherItWasRehearsed::Rehearsed || $status === self::SUCCEEDED
            ? HowTheCommandEnded::succeeded()
            : HowTheCommandEnded::failed(Optional::text($data, LifecycleField::ComposeSaid, LifecycleIsUnreadable::missing(LifecycleField::ComposeSaid)));
    }

    /**
     * Whether the report names no command, which only a start that wrote and started nothing does.
     *
     * @param array<mixed> $data
     */
    private static function ranNothing(array $data): bool
    {
        return Required::rows($data, WireField::Command, LifecycleIsUnreadable::missing(WireField::Command)) === [];
    }

    /**
     * The payload, as it actually arrived.
     *
     * `mixed` deliberately, for {@see Records::payload()}'s reason.
     *
     * @param Envelope<mixed> $envelope
     */
    private static function payload(Envelope $envelope): mixed
    {
        return LifecycleEnvelope::in($envelope)->data;
    }

    /**
     * The exact command the stack ran, word by word.
     *
     * @param array<mixed> $data
     */
    private static function command(array $data): TheCommandLine
    {
        $words = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Command, LifecycleIsUnreadable::missing(WireField::Command))) as $position => $word) {
            $words[] = is_string($word) && trim($word) !== '' ? $word : throw LifecycleIsUnreadable::entry(WireField::Command, $position);
        }

        return $words === [] ? throw LifecycleIsUnreadable::missing(WireField::Command) : TheCommandLine::of(...$words);
    }

    /**
     * Where each service the verb waited for ended up.
     *
     * @param  array<mixed>               $data
     * @return list<WhereAServiceEndedUp>
     */
    private static function services(array $data): array
    {
        $found = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Services, LifecycleIsUnreadable::missing(WireField::Services))) as $position => $row) {
            $refused = LifecycleIsUnreadable::entry(WireField::Services, $position);

            if (! is_array($row)) {
                throw $refused;
            }

            $found[] = WhereAServiceEndedUp::as(
                Required::text($row, WireField::Name, $refused),
                TheWord::in(HowAServiceRuns::tryFrom(Required::text($row, WireField::State, $refused)), HowAServiceRuns::Something),
            );
        }

        return $found;
    }

    /**
     * The services the plan left out, each with what it needed.
     *
     * @param array<mixed> $plan
     */
    private static function leftOut(array $plan): TheServicesLeftOut
    {
        if (! array_key_exists(WireField::Filtered->value, $plan)) {
            throw LifecycleIsUnreadable::missing(WireField::Filtered);
        }

        return WhatWasLeftOut::in(
            $plan[WireField::Filtered->value],
            static fn(): Throwable => LifecycleIsUnreadable::missing(WireField::Filtered),
            static fn(int $position): Throwable => LifecycleIsUnreadable::entry(WireField::Filtered, $position),
        );
    }

    /**
     * Every port the verb wanted that something else already holds, and what holds it.
     *
     * @param  array<mixed>    $data
     * @return list<APortHeld>
     */
    private static function portsHeld(array $data): array
    {
        if (! array_key_exists(LifecycleField::PortConflicts->value, $data)) {
            return [];
        }

        $found = [];

        foreach (InTheOrderSent::rows(Required::rows($data, LifecycleField::PortConflicts, LifecycleIsUnreadable::missing(LifecycleField::PortConflicts))) as $position => $row) {
            $refused = LifecycleIsUnreadable::entry(LifecycleField::PortConflicts, $position);

            if (! is_array($row)) {
                throw $refused;
            }

            $found[] = APortHeld::of(
                Required::number($row, WireField::Port, $refused),
                Required::text($row, WireField::WantedBy, $refused),
                Required::text($row, WireField::HeldBy, $refused),
            );
        }

        return $found;
    }

    /**
     * The report, with what the stack says those services amount to where it said.
     *
     * @param array<mixed> $data
     */
    private static function condition(array $data, WhatTheVerbCameTo $report): WhatTheVerbCameTo
    {
        if (! self::carries($data, WireField::Condition)) {
            return $report;
        }

        $refused = LifecycleIsUnreadable::missing(WireField::Condition);

        return $report->amountingTo(TheWord::in(HowTheStackIsRunning::tryFrom(Required::text($data, WireField::Condition, $refused)), HowTheStackIsRunning::Something));
    }

    /**
     * Whether a field the contract may leave out, or send as nothing, was sent as something.
     *
     * @param array<mixed> $data
     */
    private static function carries(array $data, NamesAWireField $field): bool
    {
        return array_key_exists($field->value, $data) && $data[$field->value] !== null;
    }
}
