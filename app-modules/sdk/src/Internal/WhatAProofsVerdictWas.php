<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;

use Closure;
use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\PluginsAreUnreadable;
use Modules\Sdk\Api\PluginWireField;
use Modules\Sdk\Api\WireField;

/**
 * Every proof a plugin install states, with what asking each came to, read off the `plugins` envelope, and one proof wherever another envelope carries it.
 *
 * Apart from {@see \Modules\Sdk\Api\PluginInstalls} for its size and its one rule: **a proof
 * with no `came_to` was not asked**, which is every proof on a reading, and it
 * is never read as passed. Each answer the stack gives is read by its own
 * word, and a word this app has no reading for is refused rather than taken
 * for any of the five.
 */
final readonly class WhatAProofsVerdictWas
{
    /**
     * Every proof, in the order the install states them.
     *
     * @param array<mixed> $install
     */
    public static function proofs(array $install): TheProofs
    {
        if (! array_key_exists(PluginWireField::Proofs->value, $install) || ! is_array($install[PluginWireField::Proofs->value])) {
            throw PluginsAreUnreadable::missing(PluginWireField::Proofs);
        }

        $found = [];

        foreach (InTheOrderSent::rows($install[PluginWireField::Proofs->value]) as $position => $row) {
            if (! is_array($row)) {
                throw PluginsAreUnreadable::entry(PluginWireField::Proofs, WireField::Proof, $position);
            }

            $found[] = self::proof(
                $row,
                static fn(NamesAWireField $field): PluginsAreUnreadable => PluginsAreUnreadable::entry(PluginWireField::Proofs, $field, $position),
                static fn(string $said): PluginsAreUnreadable => PluginsAreUnreadable::said(WireField::Outcome, $said),
            );
        }

        return TheProofs::these(...$found);
    }

    /**
     * One proof and what asking it came to, refused in the words of the envelope it sits in.
     *
     * @param array<mixed>                                       $row
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable a field of the proof that cannot be read
     * @param Closure(string): InvalidArgumentException          $unheard    an outcome this app has no reading for
     */
    public static function proof(array $row, Closure $unreadable, Closure $unheard): AProof
    {
        return AProof::of(
            Required::text($row, WireField::Proof, $unreadable(WireField::Proof)),
            Required::text($row, PluginWireField::Establishes, $unreadable(PluginWireField::Establishes)),
            Required::text($row, WireField::Asks, $unreadable(WireField::Asks)),
            Required::text($row, WireField::Why, $unreadable(WireField::Why)),
            self::cameTo($row, $unreadable, $unheard),
        );
    }

    /**
     * Every outcome a proof asked can come to, for a refusal of `not_asked` where a proof was asked.
     *
     * @return list<string>
     */
    public static function outcomes(): array
    {
        $found = [];

        foreach (WhatAProofSays::cases() as $says) {
            if ($says !== WhatAProofSays::NotAsked && $says !== WhatAProofSays::Something) {
                $found[] = $says->value;
            }
        }

        return $found;
    }

    /**
     * What asking one proof came to.
     *
     * @param array<mixed>                                       $row
     * @param Closure(NamesAWireField): InvalidArgumentException $unreadable
     * @param Closure(string): InvalidArgumentException          $unheard
     */
    public static function cameTo(array $row, Closure $unreadable, Closure $unheard): WhatAProofCameTo
    {
        if (! array_key_exists(WireField::CameTo->value, $row) || $row[WireField::CameTo->value] === null) {
            return WhatAProofCameTo::notAsked();
        }

        $verdict = $row[WireField::CameTo->value];

        if (! is_array($verdict)) {
            throw $unreadable(WireField::CameTo);
        }

        $said = Required::text($verdict, WireField::Outcome, $unreadable(WireField::Outcome));

        return match (TheWord::in(WhatAProofSays::tryFrom($said), WhatAProofSays::Something)) {
            WhatAProofSays::Passed => WhatAProofCameTo::passed(),
            WhatAProofSays::Failed => WhatAProofCameTo::failed(PluginLines::under(PluginWireField::Faults->value, ...self::faults($verdict, $unreadable))),
            WhatAProofSays::Unproven => WhatAProofCameTo::unproven(Required::text($verdict, WireField::Why, $unreadable(WireField::Why))),
            WhatAProofSays::FailingAsDeclared => WhatAProofCameTo::failingAsDeclared(PluginLines::under(WireField::Reason->value, ...self::reasons($verdict, $unreadable))),
            WhatAProofSays::Open => WhatAProofCameTo::open(Required::text($verdict, WireField::Why, $unreadable(WireField::Why))),
            WhatAProofSays::Something => WhatAProofCameTo::something(),
            WhatAProofSays::NotAsked => throw $unheard($said),
        };
    }

    /**
     * Why each failure a plugin declared it would show is one, in the stack's order.
     *
     * @param  array<mixed>                                       $verdict
     * @param  Closure(NamesAWireField): InvalidArgumentException $unreadable
     * @return list<string>
     */
    private static function reasons(array $verdict, Closure $unreadable): array
    {
        if (! array_key_exists(PluginWireField::Declared->value, $verdict) || ! is_array($verdict[PluginWireField::Declared->value])) {
            throw $unreadable(PluginWireField::Declared);
        }

        $found = [];

        foreach ($verdict[PluginWireField::Declared->value] as $declared) {
            if (! is_array($declared)) {
                throw $unreadable(PluginWireField::Declared);
            }

            $found[] = Required::text($declared, WireField::Reason, $unreadable(WireField::Reason));
        }

        return $found;
    }

    /**
     * Every fault a proof that did not hold was found with.
     *
     * @param  array<mixed>                                       $verdict
     * @param  Closure(NamesAWireField): InvalidArgumentException $unreadable
     * @return list<string>
     */
    private static function faults(array $verdict, Closure $unreadable): array
    {
        if (! array_key_exists(PluginWireField::Faults->value, $verdict) || ! is_array($verdict[PluginWireField::Faults->value])) {
            throw $unreadable(PluginWireField::Faults);
        }

        $found = [];

        foreach ($verdict[PluginWireField::Faults->value] as $fault) {
            if (! Required::isText($fault)) {
                throw $unreadable(PluginWireField::Faults);
            }

            $found[] = $fault;
        }

        return $found;
    }
}
