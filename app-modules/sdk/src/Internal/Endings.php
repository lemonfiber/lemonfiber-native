<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;
use function is_string;

use Modules\Kernel\Api\AServiceStillDown;
use Modules\Kernel\Api\HowAServiceTookIt;
use Modules\Kernel\Api\HowItEnded;
use Modules\Kernel\Api\HowServicesTookIt;
use Modules\Kernel\Api\HowToUndoIt;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheServicesStillDown;
use Modules\Kernel\Api\WhyTheStackIsNotBack;
use Modules\Sdk\Api\Fields\UpdateField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\UpkeepIsUnreadable;
use Modules\Sdk\Api\WireAftermath;
use Modules\Sdk\Api\WireField;

/**
 * What became of each service an applied update touched, and what it came to for each it started for the first time, read by {@see TheProofsOwedRead}.
 *
 * Its own reader rather than more of {@see \Modules\Sdk\Api\Standings}, for the
 * reason {@see Costs} is one: this answers a different question from the rest of
 * the payload. What is waiting is a decision an operator has yet to make, and
 * this is what happened the last time they made one — and the rule turns on
 * keeping the two apart on the screen as well as here.
 *
 * **Every field is required and none is defaulted.** The app must not substitute a
 * substituted value, and each of the three has a reassuring direction to guess
 * in: an ending nobody could read would become *updated*, a way back nobody
 * could read would become *rollback*, and both are the answer somebody would
 * stop worrying on.
 */
final readonly class Endings
{
    /**
     * The applied block, read into rows a screen can show.
     *
     * @param array<mixed> $data
     */
    public static function in(array $data): HowServicesTookIt
    {
        if (! array_key_exists(WireField::Applied->value, $data)) {
            throw UpkeepIsUnreadable::missing(WireField::Applied);
        }

        $listed = $data[WireField::Applied->value];

        if (! is_array($listed)) {
            throw UpkeepIsUnreadable::missing(WireField::Applied);
        }

        $services = [];
        $position = 0;

        foreach ($listed as $said) {
            if (! is_array($said)) {
                throw UpkeepIsUnreadable::applied($position);
            }

            $services[] = self::one($said, $position);
            ++$position;
        }

        return HowServicesTookIt::these(...$services)->stoppingAgain(self::stoppedAgain($data))->leavingDown(self::stillDown($data))->halting(WhyTheStackIsNotBack::said(Optional::text($data, WireAftermath::Halted, UpkeepIsUnreadable::missing(WireAftermath::Halted))))->proving(TheProofsOwedRead::ifSaid($data, '', static fn(string $where): UpkeepIsUnreadable => UpkeepIsUnreadable::at($where), static fn(string $where, string $said, string ...$accepted): UpkeepIsUnreadable => UpkeepIsUnreadable::word($where, $said, ...$accepted)));
    }

    /**
     * Each service the update started and stopped again, because it did not run before.
     *
     * @param array<mixed> $data
     */
    private static function stoppedAgain(array $data): Services
    {
        $refused = UpkeepIsUnreadable::missing(UpdateField::LeftStopped);
        $services = [];

        foreach (Optional::rows($data, UpdateField::LeftStopped, $refused) as $service) {
            $services[] = is_string($service) && Required::isText($service) ? ServiceId::called($service) : throw $refused;
        }

        return Services::these(...$services);
    }

    /**
     * Each service the update stopped for its backup and did not start again, with why.
     *
     * @param array<mixed> $data
     */
    private static function stillDown(array $data): TheServicesStillDown
    {
        $refused = UpkeepIsUnreadable::missing(UpdateField::StayedDown);
        $services = [];

        foreach (Optional::rows($data, UpdateField::StayedDown, $refused) as $row) {
            $services[] = is_array($row)
                ? AServiceStillDown::because(ServiceId::called(Required::text($row, WireField::Service, $refused)), Required::text($row, WireField::Because, $refused))
                : throw $refused;
        }

        return TheServicesStillDown::these(...$services);
    }

    /**
     * One service's row.
     *
     * @param array<mixed> $said
     */
    private static function one(array $said, int $position): HowAServiceTookIt
    {
        return HowAServiceTookIt::of(
            ServiceId::called(self::word($said, WireField::Service, $position)),
            TheWord::in(HowItEnded::tryFrom(self::word($said, UpdateField::Ending, $position)), HowItEnded::Something),
            TheWord::in(HowToUndoIt::tryFrom(self::word($said, WireField::Reversal, $position)), HowToUndoIt::Something),
        );
    }

    /**
     * One field of a row, where the row carries it as a word.
     *
     * @param array<mixed> $said
     */
    private static function word(array $said, NamesAWireField $field, int $position): string
    {
        if (! array_key_exists($field->value, $said)) {
            throw UpkeepIsUnreadable::applied($position);
        }

        $held = $said[$field->value];

        return is_string($held) ? $held : throw UpkeepIsUnreadable::applied($position);
    }
}
