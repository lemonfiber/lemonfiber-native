<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/**
 * What one integration key admits: every read, the reads and the short list of actions, one member's own, or a scope this app has no word for.
 */
final readonly class WhatAKeyAdmits
{
    /** @param string $member the member whose own it admits, or empty */
    private function __construct(private HowAKeyIsScoped $scoped, private string $member = '') {}

    /** Every served read and the event stream. */
    public static function reading(): self
    {
        return new self(HowAKeyIsScoped::Reading);
    }

    /** What reading admits, and the actions the contract lists as callable by a key. */
    public static function acting(): self
    {
        return new self(HowAKeyIsScoped::Acting);
    }

    /** What that household member's own session admits; a blank member is refused. */
    public static function aMembersOwn(string $member): self
    {
        if (trim($member) === '') {
            throw KeySaysNothing::about('member');
        }

        return new self(HowAKeyIsScoped::AMembersOwn, $member);
    }

    /** A scope the stack names in a word this app has no word for. */
    public static function something(): self
    {
        return new self(HowAKeyIsScoped::Something);
    }

    /** Whether minting or revoking a key of this scope may be offered: not where the scope is one this app has no word for. */
    public function isOffered(): bool
    {
        return TheActItDecides::isOffered($this->scoped);
    }

    /**
     * Say what happens for each scope, and get back what you built.
     *
     * @template R of object
     *
     * @param Closure(): R       $reading
     * @param Closure(): R       $acting
     * @param Closure(string): R $member
     * @param Closure(): R       $something
     *
     * @return R
     */
    public function either(Closure $reading, Closure $acting, Closure $member, Closure $something): object
    {
        return match ($this->scoped) {
            HowAKeyIsScoped::Reading => $reading(),
            HowAKeyIsScoped::Acting => $acting(),
            HowAKeyIsScoped::AMembersOwn => $member($this->member),
            HowAKeyIsScoped::Something => $something(),
        };
    }

    /**
     * Say what happens for each scope a key may be asked with; one this app has no word for is refused.
     *
     * @template R of object
     *
     * @param Closure(): R       $reading
     * @param Closure(): R       $acting
     * @param Closure(string): R $member
     *
     * @return R
     */
    public function asked(Closure $reading, Closure $acting, Closure $member): object
    {
        return match ($this->scoped) {
            HowAKeyIsScoped::Reading => $reading(),
            HowAKeyIsScoped::Acting => $acting(),
            HowAKeyIsScoped::AMembersOwn => $member($this->member),
            HowAKeyIsScoped::Something => throw NotAWordToSend::for('scope'),
        };
    }
}
