<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Closure;
use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\APartInFront;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\ThePartsInFront;
use Modules\Sdk\Api\FirstStartWireField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;

/**
 * The parts in front of the services an act started that it could not claim, or whose holder it could not check, wherever they sit; refused in the words of the envelope they sit in.
 *
 * A part that could not be claimed names the adapter asked only where the
 * stack named one; a part whose holder could not be checked always names it.
 */
final readonly class PartsInFrontSent
{
    /**
     * Each part that could not be claimed, as `unclaimed` carries it.
     *
     * @param list<mixed>                                             $rows
     * @param Closure(int, NamesAWireField): InvalidArgumentException $unreadable a field of the entry at that position that cannot be read
     */
    public static function unclaimed(array $rows, Closure $unreadable): ThePartsInFront
    {
        $found = [];

        foreach ($rows as $position => $row) {
            if (! is_array($row)) {
                throw $unreadable($position, WireField::Service);
            }

            $found[] = self::part($row, Optional::text($row, FirstStartWireField::Adapter, $unreadable($position, FirstStartWireField::Adapter)), static fn(NamesAWireField $field): InvalidArgumentException => $unreadable($position, $field));
        }

        return ThePartsInFront::these(...$found);
    }

    /**
     * Each part whose holder could not be checked, as `unchecked` carries it.
     *
     * @param list<mixed>                                             $rows
     * @param Closure(int, NamesAWireField): InvalidArgumentException $unreadable a field of the entry at that position that cannot be read
     */
    public static function unchecked(array $rows, Closure $unreadable): ThePartsInFront
    {
        $found = [];

        foreach ($rows as $position => $row) {
            if (! is_array($row)) {
                throw $unreadable($position, WireField::Service);
            }

            $found[] = self::part($row, Required::text($row, FirstStartWireField::Adapter, $unreadable($position, FirstStartWireField::Adapter)), static fn(NamesAWireField $field): InvalidArgumentException => $unreadable($position, $field));
        }

        return ThePartsInFront::these(...$found);
    }

    /**
     * One part, by its service and the stack's reason, with the adapter already read.
     *
     * @param array<mixed>                                       $row
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     */
    private static function part(array $row, string $adapter, Closure $unreadable): APartInFront
    {
        return APartInFront::said(
            ServiceId::called(Required::text($row, WireField::Service, $unreadable(WireField::Service))),
            $adapter,
            Required::text($row, WireField::Why, $unreadable(WireField::Why)),
        );
    }
}
