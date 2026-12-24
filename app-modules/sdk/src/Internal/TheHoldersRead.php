<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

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
 * A reach this app has no word for is read as one, never as the nearest one,
 * which would be a guess about whether the service holds it; what it says
 * beside it is read where it says anything. The reader whose envelope it is
 * builds the refusal of a field that is missing, because only it knows where
 * the list sat.
 */
final readonly class TheHoldersRead
{
    /**
     * @param array<mixed>                                       $rows    the `consumers` list, as it arrived
     * @param Closure(NamesAWireField): InvalidArgumentException $refused a field that is absent or not what the contract says
     */
    public static function in(array $rows, Closure $refused): TheHoldersReached
    {
        $found = [];

        foreach (InTheOrderSent::rows($rows) as $row) {
            if (! is_array($row)) {
                throw $refused(HandedOnWireField::Consumers);
            }

            $reach = Required::rows($row, WireField::Reach, $refused(WireField::Reach));
            $said = Required::text($reach, WireField::Reach, $refused(WireField::Reach));
            $how = TheWord::in(HowFarAHolderWasReached::tryFrom($said), HowFarAHolderWasReached::Something);

            $found[] = AHolderReached::said(
                Required::text($row, HandedOnWireField::Consumer, $refused(HandedOnWireField::Consumer)),
                $how,
                match ($how) {
                    HowFarAHolderWasReached::Updated => '',
                    HowFarAHolderWasReached::Pending, HowFarAHolderWasReached::Failed => Required::text($reach, WireField::Detail, $refused(WireField::Detail)),
                    HowFarAHolderWasReached::Something => Optional::text($reach, WireField::Detail, $refused(WireField::Detail)),
                },
            );
        }

        return TheHoldersReached::of(...$found);
    }
}
