<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\ARunStillGoing;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheRunsStillGoing;
use Modules\Sdk\Api\WireAftermath;
use Modules\Sdk\Api\WireField;

/** Each scheduled run that goes on after a stop or an uninstall, as both answers carry it. */
final readonly class RunsStillGoingSent
{
    /** @param array<array-key, mixed> $data */
    public static function in(array $data, InvalidArgumentException $refused): TheRunsStillGoing
    {
        $runs = [];

        foreach (Optional::rows($data, WireAftermath::StillGoing, $refused) as $row) {
            $runs[] = is_array($row)
                ? ARunStillGoing::of(ServiceId::called(Required::text($row, WireField::Service, $refused)), Required::text($row, WireAftermath::Stop, $refused))
                : throw $refused;
        }

        return TheRunsStillGoing::these(...$runs);
    }
}
