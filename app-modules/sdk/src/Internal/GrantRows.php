<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;

use Closure;
use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\AGrantAsked;
use Modules\Kernel\Api\AGrantEnded;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheCredentialGrants;
use Modules\Kernel\Api\TheGrantsEnded;
use Modules\Kernel\Api\WhatAnEndLeaves;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Kernel\Api\WhoseCredentialItIs;
use Modules\Sdk\Api\Fields\PluginsField;
use Modules\Sdk\Api\GrantWireField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\PluginsAreUnreadable;
use Modules\Sdk\Api\WhoseWireField;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireMoment;

/**
 * One grant of a credential to a third-party plugin, as the plugins record and the credentials read both carry it.
 *
 * One reader for both, because a grant is the same words in each place,
 * and two readers would come to read them differently. Each envelope says how
 * it refuses a row it cannot read.
 */
final readonly class GrantRows
{
    /**
     * One grant to that plugin, refusing a blank word through `$unreadable`.
     *
     * Whose credential it is stands on two words, and only the pairs the
     * contract writes are read: a service's with the service named, and the
     * operator's own with none.
     *
     * @param array<mixed>                         $row
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    public static function one(array $row, APluginId $plugin, Closure $unreadable): ACredentialGrant
    {
        $credential = self::text($row, WireField::Credential, $unreadable);
        $fills = self::text($row, WireField::For, $unreadable);
        $approved = Optional::moment($row, WireMoment::At, $unreadable(WireMoment::At));

        $grant = match (self::whose($row, $unreadable)) {
            WhoseCredentialItIs::AServices => ACredentialGrant::of($plugin, $credential, ServiceId::called(self::text($row, WireField::Of, $unreadable)), $fills, $approved),
            WhoseCredentialItIs::TheOperators => self::says($row, WireField::Of) ? throw $unreadable(WireField::Of) : ACredentialGrant::ofTheOperators($plugin, $credential, $fills, $approved),
            WhoseCredentialItIs::Something => ACredentialGrant::ofSomeoneElse($plugin, $credential, self::says($row, WireField::Of) ? Services::these(ServiceId::called(self::text($row, WireField::Of, $unreadable))) : Services::none(), $fills, $approved),
        };

        if (! self::says($row, WireField::Asks)) {
            return $grant;
        }

        return $grant->askedBy(ServiceId::called(self::text($row, WireField::Asks, $unreadable)));
    }

    /**
     * One grant as the credentials read and an ended grant carry it: to the plugin it names, standing as it says.
     *
     * @param array<mixed>                                       $row
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    public static function standing(array $row, Closure $unreadable): ACredentialGrant
    {
        $state = TheWord::in(WhetherAGrantCrosses::tryFrom(self::text($row, WireField::State, $unreadable)), WhetherAGrantCrosses::Something);

        return self::one($row, self::plugin($row, $unreadable), $unreadable)->standing($state);
    }

    /**
     * Each grant an act ended or would end, with what ending it leaves; none where the answer carries no list.
     *
     * @param array<mixed>                                                 $data
     * @param Closure(NamesAWireField, int): InvalidArgumentException      $unreadable
     */
    public static function ended(array $data, Closure $unreadable): TheGrantsEnded
    {
        if (! array_key_exists(WireField::Ended->value, $data) || $data[WireField::Ended->value] === null) {
            return TheGrantsEnded::these();
        }

        $found = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Ended, $unreadable(WireField::Ended, 0))) as $at => $ended) {
            $entry = static fn(NamesAWireField $field): InvalidArgumentException => $unreadable($field, $at);
            $ended = is_array($ended) ? $ended : throw $entry(GrantWireField::Grant);
            $found[] = AGrantEnded::of(self::standing(Required::rows($ended, GrantWireField::Grant, $entry(GrantWireField::Grant)), $entry), self::leaves($ended, $entry));
        }

        return TheGrantsEnded::these(...$found);
    }

    /**
     * Each grant an act gave again or would give again, to the plugin each names; none where the answer carries no list.
     *
     * @param array<mixed>                                            $data
     * @param Closure(NamesAWireField, int): InvalidArgumentException $unreadable
     */
    public static function given(array $data, Closure $unreadable): TheCredentialGrants
    {
        if (! array_key_exists(GrantWireField::Given->value, $data) || $data[GrantWireField::Given->value] === null) {
            return TheCredentialGrants::of();
        }

        $found = [];

        foreach (InTheOrderSent::rows(Required::rows($data, GrantWireField::Given, $unreadable(GrantWireField::Given, 0))) as $at => $given) {
            $entry = static fn(NamesAWireField $field): InvalidArgumentException => $unreadable($field, $at);
            $found[] = is_array($given) ? self::standing($given, $entry) : throw $entry(WireField::Plugin);
        }

        return TheCredentialGrants::of(...$found);
    }

    /**
     * What ending a grant leaves with the plugin, as the answer says it.
     *
     * @param array<mixed>                                       $ended
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    public static function leaves(array $ended, Closure $unreadable): WhatAnEndLeaves
    {
        return WhatAnEndLeaves::said(Required::flag($ended, WireField::Held, $unreadable(WireField::Held)), self::text($ended, GrantWireField::Rotate, $unreadable));
    }

    /**
     * Each credential the operator declined to grant it, waiting until it is granted; none where the record keeps no list.
     *
     * @param  array<mixed>           $row
     * @return list<ACredentialGrant>
     */
    public static function declinedOnTheRecord(array $row, APluginId $plugin): array
    {
        if (! array_key_exists(WireField::Declined->value, $row) || $row[WireField::Declined->value] === null) {
            return [];
        }

        $found = [];

        foreach (InTheOrderSent::rows(Required::rows($row, WireField::Declined, PluginsAreUnreadable::missing(WireField::Declined))) as $at => $grant) {
            $unreadable = static fn(NamesAWireField $field): PluginsAreUnreadable => PluginsAreUnreadable::entry(WireField::Declined, $field, $at);
            $found[] = is_array($grant) ? self::one($grant, $plugin, $unreadable)->standing(WhetherAGrantCrosses::Waiting) : throw $unreadable(WireField::Credential);
        }

        return $found;
    }

    /**
     * Each credential granted to it, none where the record keeps no list.
     *
     * @param  array<mixed> $row
     * @return list<ACredentialGrant>
     */
    public static function onTheRecord(array $row, APluginId $plugin): array
    {
        if (! array_key_exists(WireField::Granted->value, $row) || $row[WireField::Granted->value] === null) {
            return [];
        }

        if (! is_array($row[WireField::Granted->value])) {
            throw PluginsAreUnreadable::missing(WireField::Granted);
        }

        $found = [];

        foreach (InTheOrderSent::rows($row[WireField::Granted->value]) as $at => $grant) {
            $unreadable = static fn(NamesAWireField $field): PluginsAreUnreadable => PluginsAreUnreadable::entry(WireField::Granted, $field, $at);
            $found[] = is_array($grant) ? self::one($grant, $plugin, $unreadable) : throw $unreadable(WireField::Credential);
        }

        return $found;
    }

    /**
     * Each credential, another service's or the operator's own, an install would hand the plugin, each with the line it is approved by; none where a stack says nothing of it.
     *
     * @param  array<mixed>      $install
     * @return list<AGrantAsked>
     */
    public static function askedBy(array $install, APluginId $plugin): array
    {
        if (! array_key_exists(PluginsField::Granting->value, $install)) {
            return [];
        }

        if (! is_array($install[PluginsField::Granting->value])) {
            throw PluginsAreUnreadable::missing(PluginsField::Granting);
        }

        $found = [];

        foreach (InTheOrderSent::rows($install[PluginsField::Granting->value]) as $at => $asked) {
            $unreadable = static fn(NamesAWireField $field): PluginsAreUnreadable => PluginsAreUnreadable::entry(PluginsField::Granting, $field, $at);
            $found[] = is_array($asked) ? AGrantAsked::of(self::one($asked, $plugin, $unreadable), self::text($asked, WireField::Approval, $unreadable)) : throw $unreadable(WireField::Credential);
        }

        return $found;
    }

    /**
     * The plugin a grant on the credentials read is to.
     *
     * @param array<mixed>                         $row
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    public static function plugin(array $row, Closure $unreadable): APluginId
    {
        return APluginId::called(self::text($row, WireField::Plugin, $unreadable));
    }

    /**
     * Whose credential a grant carries: a service's where the row does not say, and refused where it says a word this app does not know.
     *
     * @param array<mixed>                                       $row
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    private static function whose(array $row, Closure $unreadable): WhoseCredentialItIs
    {
        return self::says($row, WhoseWireField::Owner)
            ? TheWord::in(WhoseCredentialItIs::tryFrom(self::text($row, WhoseWireField::Owner, $unreadable)), WhoseCredentialItIs::Something)
            : WhoseCredentialItIs::AServices;
    }

    /**
     * Whether a row says anything under that field; absent and null are one answer, that it does not.
     *
     * @param array<mixed> $row
     */
    private static function says(array $row, NamesAWireField $field): bool
    {
        return array_key_exists($field->value, $row) && $row[$field->value] !== null;
    }

    /**
     * A word a grant must carry.
     *
     * @param array<mixed>                         $row
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    private static function text(array $row, NamesAWireField $field, Closure $unreadable): string
    {
        return Required::text($row, $field, $unreadable($field));
    }
}
