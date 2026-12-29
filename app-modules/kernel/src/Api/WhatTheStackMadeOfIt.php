<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * What a stack said about a change it was asked to consider or to make.
 *
 * The two arms every reading here has — the stack answered, or something
 * stood in the way of asking — and a third for a change it took on as a job,
 * whose answer comes through that job later. The distinction matters more on this one
 * than on a listing. A read that fails shows an operator a stale screen; a
 * write whose answer never arrived leaves them not knowing whether their stack
 * changed.
 *
 * So the refused arm carries an {@see Obstacle} and nothing else: it says the
 * asking did not complete, and deliberately does not say the change did not
 * happen, because from here that is not known.
 */
final readonly class WhatTheStackMadeOfIt
{
    /**
     * One field holding one of two things, rather than two nullable fields.
     *
     * Two nullables can express three states this type does not have — both
     * set, and neither — and every reader would have to say what happens in
     * them. A union holds exactly the invariant: there is one answer, and it is
     * one of these. The folds elsewhere here keep a non-null default on the
     * quiet side instead, which works where the quiet side has an empty value
     * worth the name; a change that did not happen has no empty version of
     * itself.
     */
    private function __construct(private WhereTheChangeStands|Job|Obstacle $answered) {}

    /**
     * The stack considered it, and this is where it stands.
     */
    public static function said(WhereTheChangeStands $stands): self
    {
        return new self($stands);
    }

    /**
     * The stack took the change on, and this is the handle to follow it by.
     */
    public static function underway(Job $job): self
    {
        return new self($job);
    }

    /**
     * The asking did not complete, and this is what stood in the way.
     */
    public static function refused(Obstacle $why): self
    {
        return new self($why);
    }

    /**
     * Say what happens in each of the three, and get back what you built.
     *
     * @template TSaid of object
     * @template TRefused of object
     * @template TUnderway of object
     *
     * @param  Closure(WhereTheChangeStands): TSaid  $said
     * @param  Closure(Obstacle): TRefused  $refused
     * @param  Closure(Job): TUnderway  $underway
     * @return TSaid|TRefused|TUnderway
     */
    public function either(Closure $said, Closure $refused, Closure $underway): object
    {
        return match (true) {
            $this->answered instanceof Obstacle => $refused($this->answered),
            $this->answered instanceof Job => $underway($this->answered),
            $this->answered instanceof WhereTheChangeStands => $said($this->answered),
        };
    }
}
