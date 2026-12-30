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
use Modules\Sdk\Api\Fields\WiringField;
use Modules\Sdk\Api\InvitationIsUnreadable;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;
use SensitiveParameter;

/** What an invitation or a reset hands somebody to get in with, and where a reset signed them out, as the stack sent both. */
final readonly class TheWayInSent
{
    /**
     * The personal link, until when it is good and whether its page is encrypted, or nothing where the stack gave no link.
     *
     * @param array<mixed> $data
     */
    public static function in(#[SensitiveParameter] array $data): AWayIn
    {
        $link = Revealed::field($data, WireField::Link);

        if (($link[WireField::Link->value] ?? null) === null) {
            return AWayIn::none();
        }

        return AWayIn::by(
            Required::text($link, WireField::Link, InvitationIsUnreadable::missing(WireField::Link)),
            self::until($data),
            Required::flag($data, InvitationField::Encrypted, InvitationIsUnreadable::missing(InvitationField::Encrypted))
                ? WhetherTypingIsEncrypted::Encrypted
                : WhetherTypingIsEncrypted::InTheClear,
        );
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

    /** @param array<mixed> $row */
    private static function place(array $row): ASignOut
    {
        return ASignOut::at(
            TheWord::in(WhereASessionStands::tryFrom(self::under($row, InvitationField::Place)), WhereASessionStands::Something),
            TheWord::in(HowASignOutWent::tryFrom(self::under($row, WiringField::How)), HowASignOutWent::Something),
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
        if (! array_key_exists(InvitationField::LinkUntil->value, $data) || ! is_int($data[InvitationField::LinkUntil->value])) {
            throw InvitationIsUnreadable::missing(InvitationField::LinkUntil);
        }

        return Instant::atEpochSeconds($data[InvitationField::LinkUntil->value]);
    }
}
