<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheSecretAsEntered;
use Modules\Kernel\Api\WhatTheChangeReaches;
use Modules\Sdk\Api\Fields\SettingsField;
use Modules\Sdk\Internal\APath;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\SettingsRows;
use Modules\Sdk\Internal\TheProofsOwedRead;
use Modules\Sdk\Internal\TheWaitingRead;
use Modules\Sdk\Internal\WhatFollowedSent;

use function trim;

/**
 * The `settings` envelope a `settings-secret` run answered with: the secret it entered, whose it is, whether a value is held, the services it restarted and started, what the proofs owed those it started came to, those still held back, and every setting after it.
 *
 * Refused whole with {@see SettingsAreUnreadable} where any part cannot be read,
 * an answer naming no secret entered among them.
 */
final readonly class WhatTheSecretCameTo
{
    /**
     * The report.
     *
     * @param Envelope<mixed> $envelope the `settings` envelope a finished job answered with
     */
    public static function in(Envelope $envelope): TheSecretAsEntered
    {
        $data = SettingsRows::payload($envelope);
        $at = SettingsField::Entered->value;
        $entered = Required::rows($data, SettingsField::Entered, SettingsAreUnreadable::missing($at));

        return TheSecretAsEntered::said(
            Required::text($entered, WireField::Secret, SettingsAreUnreadable::missing(APath::beneath($at, WireField::Secret->value))),
            SettingsRows::whose($entered, $at),
            Required::flag($entered, WireField::Held, SettingsAreUnreadable::missing(APath::beneath($at, WireField::Held->value))),
            WhatTheChangeReaches::said(
                Services::none(),
                self::services($entered, WireField::Restarts, $at),
                self::services($entered, WireField::Starts, $at),
                TheWaitingRead::in($data, SettingsAreUnreadable::missing(WireField::Waiting->value)),
                trim(Optional::text($entered, WireField::Unrestarted, SettingsAreUnreadable::missing(APath::beneath($at, WireField::Unrestarted->value)))),
            )->proving(TheProofsOwedRead::in($entered, $at, static fn(string $where): SettingsAreUnreadable => SettingsAreUnreadable::missing($where), static fn(string $where, string $said, string ...$accepted): SettingsAreUnreadable => SettingsAreUnreadable::word($where, $said, ...$accepted))),
            TheSettingsListed::in($envelope),
        )->followedBy(WhatFollowedSent::in($data, SettingsAreUnreadable::missing(PluginWireField::Guards->value), SettingsAreUnreadable::missing(WireAftermath::Unsettled->value)));
    }

    /** @param array<mixed> $entered */
    private static function services(array $entered, NamesAWireField $field, string $at): Services
    {
        $where = APath::beneath($at, $field->value);

        return SettingsRows::services(Required::rows($entered, $field, SettingsAreUnreadable::missing($where)), $where);
    }
}
