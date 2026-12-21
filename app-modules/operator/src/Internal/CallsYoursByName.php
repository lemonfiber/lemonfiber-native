<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheCredentialsHeld;
use Native\Mobile\Edge\NativeComponent;

/**
 * Naming the operator's own credentials as the credentials read does, on a screen whose own reading names a grant by its setting alone.
 *
 * The credentials are read once, and only where a grant on the screen is of
 * the operator's own. A read that does not answer costs the name and nothing
 * else: the grant is still drawn as the operator's, by its setting.
 *
 * The screen that uses it takes {@see \Modules\Kernel\Api\Safekeeping} as a
 * private `$safekeeping` and lets go of a refused session.
 *
 * @phpstan-require-extends NativeComponent
 */
trait CallsYoursByName
{
    /** What each credential is called, once a grant of the operator's own asked for it. */
    public ?TheNamesOfYours $called = null;

    /** What each credential is called, as far as this screen has read. */
    protected function calledSoFar(): TheNamesOfYours
    {
        return $this->called ?? new TheNamesOfYours();
    }

    /** What each credential is called, read where what is drawn names the operator's own and nothing read it yet. */
    protected function calledWhere(bool $namesTheOperatorsOwn, Stack $stack, Session $session): TheNamesOfYours
    {
        if (! $namesTheOperatorsOwn || $this->called instanceof TheNamesOfYours) {
            return $this->calledSoFar();
        }

        return $this->safekeeping->heldOn($stack, $session)->either(
            found: fn(TheCredentialsHeld $held): TheNamesOfYours => $this->called = TheNamesOfYours::in($held),
            met: $this->lettingGoIfRefused($stack, $session, static fn(): TheNamesOfYours => new TheNamesOfYours()),
        );
    }
}
