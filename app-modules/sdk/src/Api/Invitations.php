<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;
use function is_bool;
use function is_int;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\InvitationEnvelope;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationToHand;
use Modules\Kernel\Api\HowTheHouseholdAsks;
use Modules\Kernel\Api\TheLibraries;
use Modules\Kernel\Api\WhatBecomesOfUnrated;
use Modules\Kernel\Api\WhatWasGranted;
use Modules\Kernel\Api\WhereTheInvitationStands;
use Modules\Kernel\Api\WhereTheyAccept;
use Modules\Kernel\Api\WhetherTheyCanAsk;
use Modules\Kernel\Api\WhoWasSwitchedOff;
use Modules\Kernel\Api\WhoWasTakenBack;
use Modules\Sdk\Api\Fields\InvitationField;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\Revealed;
use Modules\Sdk\Internal\TheWayInSent;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;
use SensitiveParameter;

/**
 * Reads the `invitation` envelope into what asking somebody in came to.
 *
 * Written the way {@see WhereTheDoorIs} is: a static fold with no state,
 * refusing anything the kernel would refuse, with {@see InvitationIsUnreadable}.
 *
 * **The address is the stack's text, unchanged**, and its caution travels with
 * it. **`rehearsed` decides which constructor answers**, so an invitation that
 * made nothing is never read as an account that exists. **What was granted is
 * read only where it was sent**: absent is an offer that wrote nothing about
 * access, which the kernel keeps apart from one that wrote no restrictions.
 * **What they ask for is held to a policy only where the stack names one**:
 * absent is no request service holding them, never a policy.
 */
final readonly class Invitations
{
    /**
     * The invitation, as the stack answered it.
     *
     * @param Envelope<mixed> $envelope the `invitation` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): AnInvitation
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data)) {
            throw InvitationIsUnreadable::missing(WireField::Data);
        }

        $toHand = AnInvitationToHand::to(self::text($data, WireField::Name), self::address($data), self::hours($data));
        $standing = self::standing($data);
        $linked = self::linked(self::text($data, InvitationField::Linked));
        $withdrawn = WhoWasTakenBack::of(...self::names($data, WireField::Withdrawn));
        $suspended = WhoWasSwitchedOff::of(...self::names($data, InvitationField::Suspended));

        $invitation = self::rehearsed($data)
            ? AnInvitation::rehearsed($toHand, $standing, $linked, $withdrawn, $suspended)
            : AnInvitation::carriedOut($toHand, $standing, $linked, $withdrawn, $suspended);
        $invitation = $invitation->lettingInBy(TheWayInSent::in($data))->signingOut(TheWayInSent::signedOut($data))->acceptedAt(self::accepting($data));

        if (! array_key_exists(WireField::Applied->value, $data) || $data[WireField::Applied->value] === null) {
            return $invitation;
        }

        return $invitation->granting(self::granted($data[WireField::Applied->value]));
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
        return InvitationEnvelope::in($envelope)->data;
    }

    /**
     * The one address to send them, with the stack's caution about it, and its
     * join link or why it has none, where it has them.
     *
     * @param array<mixed> $data
     */
    private static function address(array $data): AnAddressToHand
    {
        $caution = '';

        if (array_key_exists(WireField::Caution->value, $data) && $data[WireField::Caution->value] !== null) {
            $caution = self::text($data, WireField::Caution);
        }

        $address = AnAddressToHand::at(self::text($data, WireField::Address), $caution);
        $join = self::said(Revealed::field($data, InvitationField::Join), InvitationField::Join);
        $unjoinable = self::said($data, InvitationField::Unjoinable);

        return match (true) {
            $join !== null => AnAddressToHand::joinable($address, $join),
            $unjoinable !== null => AnAddressToHand::unjoinable($address, $unjoinable),
            default => $address,
        };
    }

    /**
     * A word the stack may leave out or send as null, or null where it did.
     *
     * @param array<mixed> $data
     */
    private static function said(#[SensitiveParameter] array $data, NamesAWireField $field): ?string
    {
        return array_key_exists($field->value, $data) && $data[$field->value] !== null ? self::text($data, $field) : null;
    }

    /**
     * Where they accept it: at the host that holds their account, or here where the stack named none.
     *
     * @param array<mixed> $data
     */
    private static function accepting(array $data): WhereTheyAccept
    {
        $host = self::said($data, WhoseWireField::OwnAccount);

        return $host === null
            ? WhereTheyAccept::here()
            : WhereTheyAccept::at($host, Required::flag($data, InvitationField::SharedBefore, InvitationIsUnreadable::missing(InvitationField::SharedBefore)));
    }

    /**
     * How many hours it stands.
     *
     * @param array<mixed> $data
     */
    private static function hours(array $data): int
    {
        if (! array_key_exists(InvitationField::Hours->value, $data) || ! is_int($data[InvitationField::Hours->value])) {
            throw InvitationIsUnreadable::missing(InvitationField::Hours);
        }

        return $data[InvitationField::Hours->value];
    }

    /**
     * Whether it only described the invitation.
     *
     * @param array<mixed> $data
     */
    private static function rehearsed(array $data): bool
    {
        if (! array_key_exists(WireField::Rehearsed->value, $data) || ! is_bool($data[WireField::Rehearsed->value])) {
            throw InvitationIsUnreadable::missing(WireField::Rehearsed);
        }

        return $data[WireField::Rehearsed->value];
    }

    /**
     * What the stack found where it was going.
     *
     * @param array<mixed> $data
     */
    private static function standing(array $data): WhereTheInvitationStands
    {
        $said = self::text($data, WireField::Standing);

        return TheWord::in(WhereTheInvitationStands::tryFrom($said), WhereTheInvitationStands::Something);
    }

    /** Whether the request service knows about them, from the word the stack wrote under that field. */
    private static function linked(string $said): WhetherTheyCanAsk
    {
        return TheWord::in(WhetherTheyCanAsk::tryFrom($said), WhetherTheyCanAsk::Something);
    }

    /** What the invitation wrote on the account, from the table the stack sent. */
    private static function granted(mixed $applied): WhatWasGranted
    {
        if (! is_array($applied)) {
            throw InvitationIsUnreadable::missing(WireField::Applied);
        }

        $unrated = self::under($applied, InvitationField::Unrated);
        $limit = '';

        if (array_key_exists(WireField::Limit->value, $applied) && $applied[WireField::Limit->value] !== null) {
            $limit = self::under($applied, WireField::Limit);
        }

        $granted = WhatWasGranted::granted(
            TheLibraries::of(...self::libraries($applied)),
            TheWord::in(WhatBecomesOfUnrated::tryFrom($unrated), WhatBecomesOfUnrated::Something),
            self::linked(self::under($applied, InvitationField::Requesting)),
            self::under($applied, InvitationField::Filtering),
            $limit,
        );

        if (! array_key_exists(InvitationField::Asking->value, $applied) || $applied[InvitationField::Asking->value] === null) {
            return $granted;
        }

        $asking = self::under($applied, InvitationField::Asking);

        return $granted->holdingTheirAskingTo(
            TheWord::in(HowTheHouseholdAsks::tryFrom($asking), HowTheHouseholdAsks::Something),
        );
    }

    /**
     * The libraries it opens, each as the operator named it.
     *
     * @param  array<mixed> $applied
     * @return list<string>
     */
    private static function libraries(array $applied): array
    {
        if (! array_key_exists(InvitationField::Libraries->value, $applied) || ! is_array($applied[InvitationField::Libraries->value])) {
            throw InvitationIsUnreadable::under(WireField::Applied, InvitationField::Libraries);
        }

        $named = [];

        foreach ($applied[InvitationField::Libraries->value] as $library) {
            if (! Required::isText($library)) {
                throw InvitationIsUnreadable::under(WireField::Applied, InvitationField::Libraries);
            }

            $named[] = $library;
        }

        return $named;
    }

    /**
     * A list of names on the envelope itself, each one text.
     *
     * @param  array<mixed> $data
     * @return list<string>
     */
    private static function names(array $data, NamesAWireField $field): array
    {
        if (! array_key_exists($field->value, $data) || ! is_array($data[$field->value])) {
            throw InvitationIsUnreadable::missing($field);
        }

        $names = [];

        foreach ($data[$field->value] as $name) {
            if (! Required::isText($name)) {
                throw InvitationIsUnreadable::missing($field);
            }

            $names[] = $name;
        }

        return $names;
    }

    /**
     * A required field of what was granted, as text.
     *
     * @param array<mixed> $applied
     */
    private static function under(array $applied, NamesAWireField $field): string
    {
        return Required::text($applied, $field, InvitationIsUnreadable::under(WireField::Applied, $field));
    }

    /**
     * A required field of the envelope itself, as text.
     *
     * @param array<mixed> $data
     */
    private static function text(#[SensitiveParameter] array $data, NamesAWireField $field): string
    {
        return Required::text($data, $field, InvitationIsUnreadable::missing($field));
    }
}
