<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;
use function is_int;

use Modules\Kernel\Api\ASignOut;
use Modules\Kernel\Api\AWayIn;
use Modules\Kernel\Api\HowASignOutWent;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\WhereASessionStands;
use Modules\Kernel\Api\WhereTheyWereSignedOut;
use Modules\Kernel\Api\WhetherTypingIsEncrypted;
use Modules\Sdk\Api\Fields\InvitationField;
use Modules\Sdk\Api\InvitationIsUnreadable;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\StateWireField;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireMoment;
use SensitiveParameter;

/** What an invitation or a reset hands somebody to get in with, and where a reset signed them out, as the stack sent both. */
final readonly class TheWayInSent
{
    /**
     * The personal link, until when it is good and whether its page is encrypted, and the one-time code, each where the stack gave one.
     *
     * @param array<mixed> $data
     */
    public static function in(#[SensitiveParameter] array $data): AWayIn
    {
        $wayIn = self::byALink($data);
        $code = Revealed::field($data, WireField::Code);
        $refused = InvitationIsUnreadable::missing(WireField::Code);

        return Optional::text($code, WireField::Code, $refused) === ''
            ? $wayIn
            : AWayIn::withACode($wayIn, Required::text($code, WireField::Code, $refused));
    }

    /**
     * Each place a reset signed somebody out of, or could not, in the stack's order.
     *
     * @param array<mixed> $data
     */
    public static function signedOut(array $data): WhereTheyWereSignedOut
    {
        $places = [];

        foreach (InTheOrderSent::rows(Required::rows($data, InvitationField::SignedOut, InvitationIsUnreadable::missing(InvitationField::SignedOut))) as $row) {
            $places[] = is_array($row) ? self::place($row) : throw InvitationIsUnreadable::missing(InvitationField::SignedOut);
        }

        return WhereTheyWereSignedOut::of(...$places);
    }

    /** @param array<mixed> $data */
    private static function byALink(#[SensitiveParameter] array $data): AWayIn
    {
        $link = Revealed::field($data, WireField::Link);
        $refused = InvitationIsUnreadable::missing(WireField::Link);

        if (Optional::text($link, WireField::Link, $refused) === '') {
            return AWayIn::none();
        }

        return AWayIn::by(
            Required::text($link, WireField::Link, $refused),
            self::until($data),
            Required::flag($data, StateWireField::Encrypted, InvitationIsUnreadable::missing(StateWireField::Encrypted))
                ? WhetherTypingIsEncrypted::Encrypted
                : WhetherTypingIsEncrypted::InTheClear,
        );
    }

    /** @param array<mixed> $row */
    private static function place(array $row): ASignOut
    {
        return ASignOut::at(
            TheWord::in(WhereASessionStands::tryFrom(self::under($row, InvitationField::Place)), WhereASessionStands::Something),
            TheWord::in(HowASignOutWent::tryFrom(self::under($row, StateWireField::How)), HowASignOutWent::Something),
            self::under($row, WireField::Said),
        );
    }

    /** @param array<mixed> $row */
    private static function under(array $row, NamesAWireField $field): string
    {
        return Required::text($row, $field, InvitationIsUnreadable::under(InvitationField::SignedOut, $field));
    }

    /** @param array<mixed> $data */
    private static function until(array $data): Instant
    {
        if (! array_key_exists(WireMoment::LinkUntil->value, $data) || ! is_int($data[WireMoment::LinkUntil->value])) {
            throw InvitationIsUnreadable::missing(WireMoment::LinkUntil);
        }

        return Instant::atEpochSeconds($data[WireMoment::LinkUntil->value]);
    }
}
