<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;

use Modules\Kernel\Api\AJobOnTheMachine;
use Modules\Kernel\Api\AServicesOwnFiles;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheJobsOnTheMachine;
use Modules\Kernel\Api\WhatForgettingTakes;
use Modules\Kernel\Api\WhatStillRuns;
use Modules\Sdk\Api\Fields\StoredField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\StoredIsUnreadable;
use Modules\Sdk\Api\WireBackup;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireMoment;

/** What the `stored` envelope says removing all of it takes, and which services hold that back, read into the kernel's shape. */
final readonly class ForgettingSent
{
    /** @param array<array-key, mixed> $data */
    public static function in(array $data): WhatForgettingTakes
    {
        return WhatForgettingTakes::said(
            Required::text($data, WireBackup::Backup, StoredIsUnreadable::missing(WireBackup::Backup)),
            self::running($data),
            BackupsSent::under($data, StoredField::OnlyBackups, StoredIsUnreadable::missing(StoredField::OnlyBackups)),
            ...self::services($data),
        )->takingOff(self::jobs($data));
    }

    /**
     * Each job a removal takes off the machine, or leaves with why.
     *
     * @param array<array-key, mixed> $data
     */
    private static function jobs(array $data): TheJobsOnTheMachine
    {
        if (! array_key_exists(StoredField::Jobs->value, $data) || $data[StoredField::Jobs->value] === null) {
            return TheJobsOnTheMachine::unread();
        }

        $jobs = [];

        foreach (InTheOrderSent::rows(Required::rows($data, StoredField::Jobs, StoredIsUnreadable::missing(StoredField::Jobs))) as $position => $row) {
            if (! is_array($row)) {
                throw StoredIsUnreadable::row(StoredField::Jobs, $position);
            }

            $jobs[] = AJobOnTheMachine::said(
                Required::text($row, WireField::Name, StoredIsUnreadable::said(StoredField::Jobs, WireField::Name, $position)),
                Required::text($row, WireField::What, StoredIsUnreadable::said(StoredField::Jobs, WireField::What, $position)),
                Optional::text($row, WireField::Kept, StoredIsUnreadable::said(StoredField::Jobs, WireField::Kept, $position)),
            );
        }

        return TheJobsOnTheMachine::these(...$jobs);
    }

    /** @param array<array-key, mixed> $data */
    private static function running(array $data): WhatStillRuns
    {
        if (! array_key_exists(WireField::Running->value, $data) || $data[WireField::Running->value] === null) {
            return WhatStillRuns::untold(Optional::text($data, WireField::Agreement, StoredIsUnreadable::missing(WireField::Agreement)));
        }

        $running = [];

        foreach (self::names($data, WireField::Running, StoredIsUnreadable::missing(WireField::Running)) as $service) {
            $running[] = ServiceId::called($service);
        }

        return WhatStillRuns::these(Services::these(...$running));
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return list<AServicesOwnFiles>
     */
    private static function services(array $data): array
    {
        $found = [];

        foreach (Required::rows($data, WireField::Services, StoredIsUnreadable::missing(WireField::Services)) as $position => $row) {
            if (! is_array($row)) {
                throw StoredIsUnreadable::row(WireField::Services, (int) $position);
            }

            $found[] = AServicesOwnFiles::of(
                ServiceId::called(Required::text($row, WireField::Service, StoredIsUnreadable::said(WireField::Services, WireField::Service, (int) $position))),
                ...self::names($row, WireMoment::At, StoredIsUnreadable::said(WireField::Services, WireMoment::At, (int) $position)),
            );
        }

        return $found;
    }

    /**
     * @param  array<array-key, mixed> $table
     * @return list<string>
     */
    private static function names(array $table, NamesAWireField $field, StoredIsUnreadable $unreadable): array
    {
        $names = [];

        foreach (Required::rows($table, $field, $unreadable) as $name) {
            if (! Required::isText($name)) {
                throw $unreadable;
            }

            $names[] = $name;
        }

        return $names;
    }
}
