<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;
use function is_string;

use Modules\Kernel\Api\AContainerLeftOver;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\WhatAVerbLeftAsItWas;
use Modules\Sdk\Api\Fields\LifecycleField;
use Modules\Sdk\Api\LifecycleIsUnreadable;
use Modules\Sdk\Api\WireAftermath;
use Modules\Sdk\Api\WireField;

/** What a verb left running that is not as the stack is written, read into the kernel's shape; a stack that left nothing so says nothing of it. */
final readonly class WhatAVerbLeftSent
{
    /** @param array<mixed> $data */
    public static function in(array $data): WhatAVerbLeftAsItWas
    {
        return WhatAVerbLeftAsItWas::missing(
            Optional::text($data, LifecycleField::Unwatched, LifecycleIsUnreadable::missing(LifecycleField::Unwatched)),
            ...self::leftOver($data),
        )->outsideTheirFence(self::outsideTheirFence($data))
            ->goingOn(RunsStillGoingSent::in($data, LifecycleIsUnreadable::missing(WireAftermath::StillGoing)));
    }

    /**
     * Each container of a service the stack no longer has.
     *
     * @param  array<mixed>             $data
     * @return list<AContainerLeftOver>
     */
    private static function leftOver(array $data): array
    {
        $found = [];

        foreach (Optional::rows($data, LifecycleField::LeftOver, LifecycleIsUnreadable::missing(LifecycleField::LeftOver)) as $position => $row) {
            $refused = LifecycleIsUnreadable::entry(LifecycleField::LeftOver, $position);

            if (! is_array($row)) {
                throw $refused;
            }

            $container = AContainerLeftOver::of(
                Required::text($row, WireField::Service, $refused),
                Required::text($row, LifecycleField::Remove, $refused),
            );
            $cutOff = array_key_exists(LifecycleField::CutOff->value, $row) && Required::flag($row, LifecycleField::CutOff, $refused);
            $found[] = $cutOff ? $container->withoutItsNetwork() : $container;
        }

        return $found;
    }

    /** @param array<mixed> $data */
    private static function outsideTheirFence(array $data): Services
    {
        $services = [];

        foreach (Optional::rows($data, LifecycleField::OutsideFence, LifecycleIsUnreadable::missing(LifecycleField::OutsideFence)) as $position => $service) {
            $services[] = is_string($service) && Required::isText($service)
                ? ServiceId::called($service)
                : throw LifecycleIsUnreadable::entry(LifecycleField::OutsideFence, $position);
        }

        return Services::these(...$services);
    }
}
