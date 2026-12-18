<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;
use function is_string;

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\AGrantChange;
use Modules\Kernel\Api\ChangingAGrant;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\WhatAnEndLeaves;
use Modules\Sdk\Api\CredentialsIsUnreadable;
use Modules\Sdk\Api\Fields\CredentialsField;
use Modules\Sdk\Api\GrantWireField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;

use function trim;

/**
 * The grants the `credentials` envelope lists, and what ending or giving one would come to or came to.
 *
 * Apart from {@see \Modules\Sdk\Api\CredentialsKept} for its size: a grant is
 * read through {@see GrantRows}, as the plugins record's are, and refused with
 * the credentials envelope's own words.
 */
final readonly class CredentialGrantsRead
{
    /**
     * Every grant of a credential to a third-party plugin, then every one waiting for a grant; none at all is an answer.
     *
     * @param  array<mixed>           $data
     * @return list<ACredentialGrant>
     */
    public static function listed(array $data): array
    {
        if (! array_key_exists(WireField::Grants->value, $data) || ! is_array($data[WireField::Grants->value])) {
            throw CredentialsIsUnreadable::missing(WireField::Grants);
        }

        $found = [];

        foreach (InTheOrderSent::rows($data[WireField::Grants->value]) as $position => $row) {
            $unreadable = static fn(NamesAWireField $field): CredentialsIsUnreadable => CredentialsIsUnreadable::grant(WireField::Grants, $field, $position);
            $found[] = is_array($row) ? GrantRows::standing($row, $unreadable) : throw $unreadable(WireField::Plugin);
        }

        return $found;
    }

    /**
     * What ending or giving one grant would come to or came to, which an answer to that change must carry.
     *
     * @param array<mixed> $data
     */
    public static function changed(array $data, ChangingAGrant $how): AGrantChange
    {
        return $how === ChangingAGrant::Give ? self::given($data) : self::revoked($data);
    }

    /**
     * What giving a waiting grant would come to or came to, which leaves nothing behind.
     *
     * @param array<mixed> $data
     */
    private static function given(array $data): AGrantChange
    {
        if (! array_key_exists(WireField::Granted->value, $data) || ! is_array($data[WireField::Granted->value])) {
            throw CredentialsIsUnreadable::missing(WireField::Granted);
        }

        $granted = $data[WireField::Granted->value];
        $done = Required::flag($granted, CredentialsField::Given, CredentialsIsUnreadable::missing(CredentialsField::Given));

        return self::change(ChangingAGrant::Give, $granted, $done, WhatAnEndLeaves::nothing());
    }

    /**
     * What ending a grant would come to or came to, with what ending it leaves with the plugin.
     *
     * @param array<mixed> $data
     */
    private static function revoked(array $data): AGrantChange
    {
        if (! array_key_exists(WireField::Revoked->value, $data) || ! is_array($data[WireField::Revoked->value])) {
            throw CredentialsIsUnreadable::missing(WireField::Revoked);
        }

        $revoked = $data[WireField::Revoked->value];
        $done = Required::flag($revoked, WireField::Ended, CredentialsIsUnreadable::missing(WireField::Ended));
        $leaves = GrantRows::leaves($revoked, static fn(NamesAWireField $inner): CredentialsIsUnreadable => CredentialsIsUnreadable::missing($inner));

        return self::change(ChangingAGrant::Revoke, $revoked, $done, $leaves);
    }

    /**
     * The change one answer carries: its name, the grant, what restarts and, once made, why they did not.
     *
     * @param array<mixed> $change
     */
    private static function change(ChangingAGrant $how, array $change, bool $done, WhatAnEndLeaves $leaves): AGrantChange
    {
        $agreement = self::agreement($change);
        $within = static fn(NamesAWireField $inner): CredentialsIsUnreadable => CredentialsIsUnreadable::within(GrantWireField::Grant, $inner);
        $grant = GrantRows::standing(Required::rows($change, GrantWireField::Grant, CredentialsIsUnreadable::missing(GrantWireField::Grant)), $within);
        $restarts = Services::these(...self::restarts($change));

        return $done
            ? AGrantChange::done($how, $agreement, $grant, $restarts, self::unrestarted($change), $leaves)
            : AGrantChange::read($how, $agreement, $grant, $restarts, $leaves);
    }

    /**
     * The name the reading goes by.
     *
     * @param array<mixed> $change
     */
    private static function agreement(array $change): string
    {
        if (! array_key_exists(WireField::Agreement->value, $change) || ! is_string($change[WireField::Agreement->value])) {
            throw CredentialsIsUnreadable::missing(WireField::Agreement);
        }

        return $change[WireField::Agreement->value];
    }

    /**
     * Why the services did not restart, blank where the stack said nothing.
     *
     * @param array<mixed> $change
     */
    private static function unrestarted(array $change): string
    {
        if (! array_key_exists(WireField::Unrestarted->value, $change) || $change[WireField::Unrestarted->value] === null) {
            return '';
        }

        if (! is_string($change[WireField::Unrestarted->value])) {
            throw CredentialsIsUnreadable::missing(WireField::Unrestarted);
        }

        return $change[WireField::Unrestarted->value];
    }

    /**
     * The plugin's services the change restarts.
     *
     * @param  array<mixed>    $change
     * @return list<ServiceId>
     */
    private static function restarts(array $change): array
    {
        if (! array_key_exists(WireField::Restarts->value, $change) || ! is_array($change[WireField::Restarts->value])) {
            throw CredentialsIsUnreadable::missing(WireField::Restarts);
        }

        $found = [];

        foreach ($change[WireField::Restarts->value] as $service) {
            $found[] = is_string($service) && trim($service) !== '' ? ServiceId::called($service) : throw CredentialsIsUnreadable::missing(WireField::Restarts);
        }

        return $found;
    }
}
