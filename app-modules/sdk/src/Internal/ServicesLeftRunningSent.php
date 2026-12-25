<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Closure;
use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;

/** Every service an act could not stop again, each with the stack's reason, as `unstopped` carries it wherever it sits; refused in the words of the envelope it sits in. */
final readonly class ServicesLeftRunningSent
{
    /**
     * Every service left running, in the stack's order.
     *
     * @param list<mixed>                                             $rows
     * @param Closure(int, NamesAWireField): InvalidArgumentException $unreadable a field of the entry at that position that cannot be read
     */
    public static function in(array $rows, Closure $unreadable): TheServicesLeftRunning
    {
        $found = [];

        foreach ($rows as $position => $row) {
            if (! is_array($row)) {
                throw $unreadable($position, WireField::Service);
            }

            $found[] = AServiceLeftRunning::said(
                ServiceId::called(Required::text($row, WireField::Service, $unreadable($position, WireField::Service))),
                Required::text($row, WireField::Because, $unreadable($position, WireField::Because)),
            );
        }

        return TheServicesLeftRunning::these(...$found);
    }
}
