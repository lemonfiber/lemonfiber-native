<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\HouseholdEnvelope;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\WherePeopleSignIn;
use Modules\Sdk\Api\Fields\HouseholdField;
use Modules\Sdk\Api\HouseholdIsUnreadable;
use Modules\Sdk\Api\WireField;

/** Where people make their account, as the household's own reading says it; by invitation where it says nothing of it. */
final readonly class WherePeopleSignInSent
{
    /** @param Envelope<mixed> $envelope */
    public static function in(Envelope $envelope): WherePeopleSignIn
    {
        $data = self::payload(Wire::checked($envelope));

        if (! is_array($data) || ! array_key_exists(HouseholdField::SignsInItself->value, $data) || $data[HouseholdField::SignsInItself->value] === null) {
            return WherePeopleSignIn::byInvitation();
        }

        $there = $data[HouseholdField::SignsInItself->value];

        if (! is_array($there)) {
            throw HouseholdIsUnreadable::missing(HouseholdField::SignsInItself);
        }

        return WherePeopleSignIn::there(
            Required::text($there, WireField::Said, HouseholdIsUnreadable::missing(WireField::Said)),
            self::address($there),
        );
    }

    /**
     * The payload, as it actually arrived.
     *
     * @param Envelope<mixed> $envelope
     */
    private static function payload(Envelope $envelope): mixed
    {
        return HouseholdEnvelope::in($envelope)->data;
    }

    /** @param array<mixed> $there */
    private static function address(array $there): AnAddressToHand
    {
        if (! array_key_exists(WireField::Address->value, $there) || $there[WireField::Address->value] === null) {
            return AnAddressToHand::none();
        }

        return AnAddressToHand::at(Required::text($there, WireField::Address, HouseholdIsUnreadable::missing(WireField::Address)), caution: '');
    }
}
