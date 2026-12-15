<?php

declare(strict_types=1);

namespace Modules\Connection\Api;

use Modules\Connection\Internal\InUseKept;
use Modules\Connection\Internal\WhenItWasSaidAsKept;
use Modules\Kernel\Api\Capture;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\ForgetsAStack;
use Modules\Kernel\Api\Forgotten;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Noted;
use Modules\Kernel\Api\SayingItIsInUse;
use Modules\Kernel\Api\Sealed;
use Modules\Kernel\Api\SealedPayload;
use Modules\Kernel\Api\SealStanding;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Shape;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\Unsealed;
use Modules\Kernel\Api\Whose;

/**
 * Saying to a stack that a member's app is in use, so the grant they play on holds while the phone is used.
 *
 * Asked by a member's screen each time it looks, and said only where it is
 * due: on the first look after the app comes in front, whether it
 * launched or came back, and a day after it was last said while it stays in
 * front. Never for the operator, and never while nobody is looking, so a wake
 * in the background says nothing.
 *
 * When it was last said, and whose session said it, is kept per stack, sealed.
 * It is noted whatever the core answered, so a stack that refuses is asked
 * again at the next arrival or a day later, never on every look. A session
 * the stack refused is let go of, as every screen lets go of one.
 */
final readonly class SayingTheAppIsInUse implements ForgetsAStack
{
    use LetsGoOfARefusedSession;

    public function __construct(
        private Capture $capture,
        private SecureStorage $storage,
        private SayingItIsInUse $core,
        private TheGrantForThisDevice $grants,
        private Sealed $seal,
        private InUseKept $kept,
        private Clock $clock,
    ) {}

    /** Say it on this stack where it is due. */
    public function lookedAt(Stack $stack): WhetherItWasSaid
    {
        if (! $this->capture->isInFront()) {
            return WhetherItWasSaid::NothingToSay;
        }

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session, Whose $whose): WhetherItWasSaid => $whose->either(
                operator: static fn(): WhetherItWasSaid => WhetherItWasSaid::NothingToSay,
                member: fn(): WhetherItWasSaid => $this->isDue($stack->id(), $whose)
                    ? $this->say($stack, $session, $whose)
                    : WhetherItWasSaid::NotDue,
            ),
            notHeld: static fn(): WhetherItWasSaid => WhetherItWasSaid::NothingToSay,
        );
    }

    public function forgetTheStack(StackId $stack): Forgotten
    {
        return $this->kept->forget($this->seal->stack($stack));
    }

    public function keepsAnythingOf(StackId $stack): bool
    {
        if ($this->seal->standing() === SealStanding::Unavailable) {
            return true;
        }

        return $this->kept->found($this->seal->stack($stack))->holdsSomething();
    }

    /** Whether this member's app has not said it here since it came in front, or for a day. */
    private function isDue(StackId $stack, Whose $whose): bool
    {
        return $this->kept->found($this->seal->stack($stack))->either(
            found: fn(SealedPayload $payload, Shape $shape): WhenItWasSaidAsKept => $this->seal->open($payload)->either(
                opened: static fn(Unsealed $value): WhenItWasSaidAsKept => WhenItWasSaidAsKept::read($shape, $value),
                unreadable: static fn(): WhenItWasSaidAsKept => WhenItWasSaidAsKept::never(),
            ),
            none: static fn(): WhenItWasSaidAsKept => WhenItWasSaidAsKept::never(),
        )->isDueFor($whose, $this->capture->cameToTheFront(), $this->clock->now());
    }

    /** Say it, note that it was said, and let the grant kept here stand as long as the core renewed it to. */
    private function say(Stack $stack, Session $session, Whose $whose): WhetherItWasSaid
    {
        $now = $this->clock->now();
        $went = $this->core->spoke($stack, $session);

        $this->seal->seal(WhenItWasSaidAsKept::written($now, $whose))->either(
            sealed: fn(SealedPayload $payload): Noted => $this->kept->keep($this->seal->stack($stack->id()), $payload, Shape::current(), $now),
            refused: static fn(): Noted => Noted::notKept(),
        );

        return $went->either(
            renewed: function (Instant $lapsesAt) use ($stack, $whose): WhetherItWasSaid {
                $this->grants->renewedUntil($stack->id(), $whose, $lapsesAt);

                return WhetherItWasSaid::Said;
            },
            refused: $this->lettingGoIfRefused($stack, $session, static fn(): WhetherItWasSaid => WhetherItWasSaid::Refused),
        );
    }
}
