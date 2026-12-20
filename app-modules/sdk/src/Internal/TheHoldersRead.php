<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_map;

use Closure;
use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AHolderReached;
use Modules\Kernel\Api\HowFarAHolderWasReached;
use Modules\Kernel\Api\TheHoldersReached;
use Modules\Sdk\Api\HandedOnWireField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;

/**
 * Each service a handed-on credential reached, and how far, read from the `consumers` a replacement or a changed login carries.
 *
 * A reach this app has no case for is refused rather than drawn as the
 * nearest one, which would be a guess about whether the service holds it. The
 * reader whose envelope it is builds the refusal, because only it knows where
 * the list sat.
 */
final readonly class TheHoldersRead
{
    /**
     * @param array<mixed>                                                    $rows    the `consumers` list, as it arrived
     * @param Closure(NamesAWireField): InvalidArgumentException              $refused a field that is absent or not what the contract says
     * @param Closure(NamesAWireField, string, string...): InvalidArgumentException $unknown a word this app has no case for
     */
    public static function in(array $rows, Closure $refused, Closure $unknown): TheHoldersReached
    {
        $found = [];

        foreach (InTheOrderSent::rows($rows) as $row) {
            if (! is_array($row)) {
                throw $refused(HandedOnWireField::Consumers);
            }

            $reach = Required::rows($row, WireField::Reach, $refused(WireField::Reach));
            $said = Required::text($reach, WireField::Reach, $refused(WireField::Reach));
            $how = HowFarAHolderWasReached::tryFrom($said)
                ?? throw $unknown(WireField::Reach, $said, ...array_map(static fn(HowFarAHolderWasReached $case): string => $case->value, HowFarAHolderWasReached::cases()));

            $found[] = AHolderReached::said(
                Required::text($row, HandedOnWireField::Consumer, $refused(HandedOnWireField::Consumer)),
                $how,
                $how === HowFarAHolderWasReached::Updated ? '' : Required::text($reach, WireField::Detail, $refused(WireField::Detail)),
            );
        }

        return TheHoldersReached::of(...$found);
    }
}
