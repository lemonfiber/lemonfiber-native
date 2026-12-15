<?php

declare(strict_types=1);

namespace Modules\Wayfinding\Api\Screens;

use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeComponent;

/**
 * Signing out of the stack a screen is about, from the action its top bar draws while this phone is signed in to it.
 *
 * @phpstan-require-extends NativeComponent
 */
trait SignsOut
{
    /** Whether the top bar draws signing out: only while this phone holds a session for the stack. */
    public function maySignOut(): bool
    {
        return $this->around->isSignedInTo($this->stack());
    }

    /** Sign out of the stack, and return to signing in to it, saying whether the stack heard. */
    public function signOut(): void
    {
        $stack = $this->stack();
        $came = $this->around->signOutOf($stack);

        $this->navigate(AStacksScreen::SignIn->forTheStack($stack->id()), [AStacksScreen::SIGNING_OUT_CAME_TO => $came->value]);
    }
}
