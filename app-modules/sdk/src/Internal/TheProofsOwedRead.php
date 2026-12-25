<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_is_list;

use Closure;
use InvalidArgumentException;

use function is_array;
use function is_string;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheConnections;
use Modules\Kernel\Api\ThePartsInFront;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\WhatClaimingCameTo;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Sdk\Api\FirstStartWireField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;

use function trim;

/**
 * What an act came to for the services it started for the first time, wherever an act carries it: what claiming the part in front of each came to, each proof asked, each service stopped again or left running, and why the proofs could not be asked.
 *
 * A settings act's `entered` and `change` always say what the proofs came to
 * and may leave the claims out; a start or an update may leave any of it
 * out, which is none. Whatever cannot be read is refused, by the path of what
 * cannot be read, in the words of the envelope it sits in.
 */
final readonly class TheProofsOwedRead
{
    /**
     * What a settings act's proofs and claims came to.
     *
     * @param array<mixed>                                               $act        the `entered` or `change` table
     * @param string                                                     $at         where that table sits
     * @param Closure(string): InvalidArgumentException                  $unreadable what cannot be read, by where it sits
     * @param Closure(string, string, string...): InvalidArgumentException $unheard  a word where one of others was owed, by where it sits
     */
    public static function in(array $act, string $at, Closure $unreadable, Closure $unheard): WhatTheProofsOwedCameTo
    {
        $proved = APath::beneath($at, FirstStartWireField::Proved->value);
        $stopped = APath::beneath($at, WireField::Stopped->value);
        $unstopped = APath::beneath($at, FirstStartWireField::Unstopped->value);

        return WhatTheProofsOwedCameTo::said(
            self::proved(self::owed($act, FirstStartWireField::Proved, $proved, $unreadable), $proved, $unreadable, $unheard),
            self::services(self::owed($act, WireField::Stopped, $stopped, $unreadable), $stopped, $unreadable),
            ServicesLeftRunningSent::in(self::owed($act, FirstStartWireField::Unstopped, $unstopped, $unreadable), self::entries($unstopped, $unreadable)),
            self::unasked($act, $at, $unreadable),
        )->claiming(WhatClaimingCameTo::said(self::claimed($act, $at, $unreadable), ThePartsInFront::these(), self::unchecked($act, $at, $unreadable)));
    }

    /**
     * What a start's or an update's proofs and claims came to, any part of which the stack may leave out.
     *
     * @param array<mixed>                                                 $act        the report
     * @param string                                                       $at         where it sits, blank at the top of the answer
     * @param Closure(string): InvalidArgumentException                    $unreadable what cannot be read, by where it sits
     * @param Closure(string, string, string...): InvalidArgumentException $unheard    a word where one of others was owed, by where it sits
     */
    public static function ifSaid(array $act, string $at, Closure $unreadable, Closure $unheard): WhatTheProofsOwedCameTo
    {
        $proved = APath::beneath($at, FirstStartWireField::Proved->value);
        $stopped = APath::beneath($at, WireField::Stopped->value);
        $unstopped = APath::beneath($at, FirstStartWireField::Unstopped->value);
        $unclaimed = APath::beneath($at, FirstStartWireField::Unclaimed->value);

        return WhatTheProofsOwedCameTo::said(
            self::proved(self::said($act, FirstStartWireField::Proved, $proved, $unreadable), $proved, $unreadable, $unheard),
            self::services(self::said($act, WireField::Stopped, $stopped, $unreadable), $stopped, $unreadable),
            ServicesLeftRunningSent::in(self::said($act, FirstStartWireField::Unstopped, $unstopped, $unreadable), self::entries($unstopped, $unreadable)),
            self::unasked($act, $at, $unreadable),
        )->claiming(WhatClaimingCameTo::said(
            self::claimed($act, $at, $unreadable),
            PartsInFrontSent::unclaimed(self::said($act, FirstStartWireField::Unclaimed, $unclaimed, $unreadable), self::entries($unclaimed, $unreadable)),
            self::unchecked($act, $at, $unreadable),
        ));
    }

    /**
     * Each claim it asked, as a connection.
     *
     * @param array<mixed>                              $act
     * @param Closure(string): InvalidArgumentException $unreadable
     */
    private static function claimed(array $act, string $at, Closure $unreadable): TheConnections
    {
        $where = APath::beneath($at, FirstStartWireField::Claimed->value);

        return TheConnections::these(...TheConnectionsSent::in(self::said($act, FirstStartWireField::Claimed, $where, $unreadable), self::entries($where, $unreadable)));
    }

    /**
     * Each part whose holder could not be checked.
     *
     * @param array<mixed>                              $act
     * @param Closure(string): InvalidArgumentException $unreadable
     */
    private static function unchecked(array $act, string $at, Closure $unreadable): ThePartsInFront
    {
        $where = APath::beneath($at, FirstStartWireField::Unchecked->value);

        return PartsInFrontSent::unchecked(self::said($act, FirstStartWireField::Unchecked, $where, $unreadable), self::entries($where, $unreadable));
    }

    /**
     * Why the proofs went unasked, or blank where the stack said nothing of it.
     *
     * @param array<mixed>                              $act
     * @param Closure(string): InvalidArgumentException $unreadable
     */
    private static function unasked(array $act, string $at, Closure $unreadable): string
    {
        return trim(Optional::text($act, FirstStartWireField::Unasked, $unreadable(APath::beneath($at, FirstStartWireField::Unasked->value))));
    }

    /**
     * A refusal of a field of one entry of the list at `$where`, by its path.
     *
     * @param  Closure(string): InvalidArgumentException                  $unreadable
     * @return Closure(int, NamesAWireField): InvalidArgumentException
     */
    private static function entries(string $where, Closure $unreadable): Closure
    {
        return static fn(int $position, NamesAWireField $field): InvalidArgumentException => $unreadable(APath::beneath(APath::beneath($where, $position), $field->value));
    }

    /**
     * A list the act must carry, refused where it is absent or not a list.
     *
     * @param  array<mixed>                              $act
     * @param  Closure(string): InvalidArgumentException $unreadable
     * @return list<mixed>
     */
    private static function owed(array $act, NamesAWireField $field, string $where, Closure $unreadable): array
    {
        $rows = Required::rows($act, $field, $unreadable($where));

        return array_is_list($rows) ? $rows : throw $unreadable($where);
    }

    /**
     * A list the act may leave out, which is none.
     *
     * @param  array<mixed>                              $act
     * @param  Closure(string): InvalidArgumentException $unreadable
     * @return list<mixed>
     */
    private static function said(array $act, NamesAWireField $field, string $where, Closure $unreadable): array
    {
        return Optional::rows($act, $field, $unreadable($where));
    }

    /**
     * Each service a list names, in its order.
     *
     * @param list<mixed>                               $named
     * @param Closure(string): InvalidArgumentException $unreadable
     */
    private static function services(array $named, string $where, Closure $unreadable): Services
    {
        $services = [];

        foreach ($named as $position => $service) {
            $services[] = is_string($service) && trim($service) !== '' ? ServiceId::called($service) : throw $unreadable(APath::beneath($where, $position));
        }

        return Services::these(...$services);
    }

    /**
     * Each proof asked.
     *
     * @param list<mixed>                                               $rows
     * @param Closure(string): InvalidArgumentException                 $unreadable
     * @param Closure(string, string, string...): InvalidArgumentException $unheard
     */
    private static function proved(array $rows, string $where, Closure $unreadable, Closure $unheard): TheProofs
    {
        $found = [];

        foreach ($rows as $position => $row) {
            $found[] = self::proof($row, APath::beneath($where, $position), $unreadable, $unheard);
        }

        return TheProofs::these(...$found);
    }

    /**
     * One proof, with the service it was asked of where the stack named one.
     *
     * @param Closure(string): InvalidArgumentException                 $unreadable
     * @param Closure(string, string, string...): InvalidArgumentException $unheard
     */
    private static function proof(mixed $row, string $where, Closure $unreadable, Closure $unheard): AProof
    {
        if (! is_array($row)) {
            throw $unreadable($where);
        }

        $proof = WhatAProofsVerdictWas::proof(
            $row,
            static fn(NamesAWireField $field): InvalidArgumentException => $unreadable(APath::beneath($where, $field->value)),
            static fn(string $said): InvalidArgumentException => $unheard(
                APath::beneath(APath::beneath($where, WireField::CameTo->value), WireField::Outcome->value),
                $said,
                ...WhatAProofsVerdictWas::outcomes(),
            ),
        );
        $of = trim(Optional::text($row, WireField::Of, $unreadable(APath::beneath($where, WireField::Of->value))));

        return $of === '' ? $proof : $proof->askedOf(ServiceId::called($of));
    }
}
