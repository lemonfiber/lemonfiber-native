<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;

use InvalidArgumentException;
use Modules\Kernel\Api\AMomentOfTheirWayIn;
use Modules\Kernel\Api\HowALockStands;
use Modules\Kernel\Api\HowAMemberGetsIn;
use Modules\Kernel\Api\HowSomebodyGetsIn;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\WhatHappenedToTheirWayIn;
use Modules\Kernel\Api\WhereAPasswordWasChosen;
use Modules\Sdk\Api\Fields\HouseholdField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\StateWireField;
use Modules\Sdk\Api\WhoseWireField;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireMoment;

/** How a member gets in to their account, as their row in the household carries it. */
final readonly class HowTheyGetInSent
{
    /**
     * The stack's word and sentence for it, each moment on record and any lock, or that the stack said nothing of it.
     *
     * @param array<mixed> $member
     */
    public static function in(array $member, InvalidArgumentException $refused): HowAMemberGetsIn
    {
        $way = Optional::text($member, HouseholdField::WayIn, $refused);
        $getsIn = $way === ''
            ? self::elsewhere($member, $refused)
            : HowAMemberGetsIn::said(
                TheWord::in(HowSomebodyGetsIn::tryFrom($way), HowSomebodyGetsIn::Something),
                Required::text($member, HouseholdField::WaySaid, $refused),
                ...self::chosen($member, $refused),
                ...self::moment($member, HouseholdField::CodeUsed, WhatHappenedToTheirWayIn::UsedTheirCode, $refused),
                ...self::moment($member, HouseholdField::InvitedAt, WhatHappenedToTheirWayIn::WasInvited, $refused),
                ...self::moment($member, WireMoment::LinkUntil, WhatHappenedToTheirWayIn::TheirLinkEnds, $refused),
                ...self::moment($member, HouseholdField::TriedAt, WhatHappenedToTheirWayIn::WasTried, $refused),
            );
        $lock = self::table($member, HouseholdField::Locked, $refused);

        return $lock === [] ? $getsIn : HowAMemberGetsIn::lockedOut(
            $getsIn,
            Required::text($lock, WireField::Said, $refused),
            AMomentOfTheirWayIn::of(WhatHappenedToTheirWayIn::WasLocked, Instant::atEpochSeconds(Required::number($lock, WireMoment::At, $refused))),
            ...self::untilItOpens($lock, $refused),
        );
    }

    /**
     * When the lock is over, or nothing where the account stays off after it.
     *
     * @param  array<mixed>              $lock
     * @return list<AMomentOfTheirWayIn>
     */
    private static function untilItOpens(array $lock, InvalidArgumentException $refused): array
    {
        $stands = TheWord::in(HowALockStands::tryFrom(Required::text($lock, WireField::Standing, $refused)), HowALockStands::Something);
        $until = Instant::atEpochSeconds(Required::number($lock, WireField::Until, $refused));

        return $stands->opensByItself() ? [AMomentOfTheirWayIn::of(WhatHappenedToTheirWayIn::TheLockEnds, $until)] : [];
    }

    /**
     * With an account they have at a host outside the stack, or that the stack said nothing of it.
     *
     * @param array<mixed> $member
     */
    private static function elsewhere(array $member, InvalidArgumentException $refused): HowAMemberGetsIn
    {
        $host = Optional::text($member, WhoseWireField::OwnAccount, $refused);

        return $host === '' ? HowAMemberGetsIn::unsaid() : HowAMemberGetsIn::withAnAccountAt(
            $host,
            Required::flag($member, StateWireField::Accepted, $refused),
            ...self::moment($member, HouseholdField::InvitedAt, WhatHappenedToTheirWayIn::WasInvited, $refused),
        );
    }

    /**
     * When they chose a password and where, or nothing where that is not on record.
     *
     * @param  array<mixed>              $member
     * @return list<AMomentOfTheirWayIn>
     */
    private static function chosen(array $member, InvalidArgumentException $refused): array
    {
        $chosen = self::table($member, StateWireField::Chosen, $refused);

        return $chosen === [] ? [] : [AMomentOfTheirWayIn::of(
            WhatHappenedToTheirWayIn::choosingAt(TheWord::in(WhereAPasswordWasChosen::tryFrom(Required::text($chosen, WireField::By, $refused)), WhereAPasswordWasChosen::Something)),
            Instant::atEpochSeconds(Required::number($chosen, WireMoment::At, $refused)),
        )];
    }

    /**
     * @param  array<mixed>              $member
     * @return list<AMomentOfTheirWayIn>
     */
    private static function moment(array $member, NamesAWireField $field, WhatHappenedToTheirWayIn $what, InvalidArgumentException $refused): array
    {
        $seconds = Optional::number($member, $field, $refused);

        return $seconds === null ? [] : [AMomentOfTheirWayIn::of($what, Instant::atEpochSeconds($seconds))];
    }

    /**
     * What sits under one field, or nothing where the stack left it out or gave none.
     *
     * @param  array<mixed> $member
     * @return array<mixed>
     */
    private static function table(array $member, NamesAWireField $field, InvalidArgumentException $refused): array
    {
        return array_key_exists($field->value, $member) && $member[$field->value] !== null
            ? Required::rows($member, $field, $refused)
            : [];
    }
}
