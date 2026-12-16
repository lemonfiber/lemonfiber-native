<?php

declare(strict_types=1);

namespace Modules\Household\Internal\Screens;

use Closure;
use Illuminate\View\View;
use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Connection\Api\SayingTheAppIsInUse;
use Modules\Design\Api\WritesItsTaps;
use Modules\Household\Internal\OffersTheAppsSettings;
use Modules\Household\Internal\Presenters\HowWhatTheyWatchedReads;
use Modules\Household\Internal\ViewModels\WhatTheyTurnedOutToHaveWatched;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\Concealed;
use Modules\Kernel\Api\HidingWhatTheyWatched;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\KeepingWhatTheyWatched;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Kernel\Api\WhatTheirHistorySays;
use Modules\Kernel\Api\WhetherItIsOffered;
use Modules\Kernel\Api\Whose;
use Modules\Stacks\Api\AStacksScreen;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\ReadsAStackOnceAFrame;
use Modules\Wayfinding\Api\TheWayAround;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

use function view;

/**
 * What the member watched, in plain words: what, when they started it and how far through they got, with hiding it and showing it again.
 *
 * Whose history it is, is the core's answer for whoever signed in: the screen
 * asks as the session it holds and draws what came back, refusal included.
 * Where the operator turned members' history off, the member is told so and
 * offered nothing. `Concealed`, because what somebody watched is theirs alone.
 */
#[Lazy]
#[Concealed]
#[ItsContent(WhatItShowsDoes::ChangesOnlyWhenAsked)]
final class WhatYouWatched extends NativeComponent
{
    use AsksTheStackAgain;
    use WritesItsTaps;
    use OffersTheAppsSettings;
    use FindsItsWayAroundTheHouse;
    use LetsGoOfARefusedSession;
    use ReadsAStackOnceAFrame;

    public const string TEMPLATE = 'household::what-you-watched';

    /** What came back, once the frame has asked or hiding or showing it has answered. */
    public ?WhatTheyTurnedOutToHaveWatched $answered = null;

    public function __construct(
        private readonly KeepingWhatTheyWatched $keeping,
        private readonly SecureStorage $storage,
        protected readonly TheWayAround $around,
        protected readonly TheAppsSettings $settings,
        private readonly Clock $clock,
        protected readonly SayingTheAppIsInUse $inUse,
    ) {}

    /** Ask the machine again. */
    public function again(): void
    {
        $this->answered = null;
    }

    public function render(): View
    {
        $this->aFrameBegins();

        return view(self::TEMPLATE);
    }

    /** What they watched, asked once. */
    public function answer(): WhatTheyTurnedOutToHaveWatched
    {
        if (! $this->answered instanceof WhatTheyTurnedOutToHaveWatched) {
            $this->readsItsStack();
            $this->answered = $this->asked(fn(Stack $stack, Session $session, Whose $whose): WhatTheirHistorySays => $this->keeping->watched($stack, $session, $whose));
        }

        return $this->answered;
    }

    /** Whether the house lets the member hide their history or show it again, which only a house that says so does. */
    public function mayHide(): bool
    {
        return $this->around->offers($this->stack(), HidingWhatTheyWatched::Hide) === WhetherItIsOffered::Offered;
    }

    /** Hide it, so the house shows it to nobody until it is shown again. */
    public function hide(): void
    {
        $this->answered = $this->asked(fn(Stack $stack, Session $session): WhatTheirHistorySays => $this->keeping->hide($stack, $session));
    }

    /** Show it again. */
    public function showAgain(): void
    {
        $this->answered = $this->asked(fn(Stack $stack, Session $session): WhatTheirHistorySays => $this->keeping->showAgain($stack, $session));
    }

    /** Where a session that has ended is renewed. */
    public function signIn(): string
    {
        return AStacksScreen::SignIn->forTheStack($this->stack()->id());
    }

    /** @param Closure(Stack, Session, Whose): WhatTheirHistorySays $asking */
    private function asked(Closure $asking): WhatTheyTurnedOutToHaveWatched
    {
        $stack = $this->stack();
        $reads = new HowWhatTheyWatchedReads($this->clock->now());

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session, Whose $whose): WhatTheyTurnedOutToHaveWatched => $asking($stack, $session, $whose)->either(
                said: $reads->these(...),
                met: function (Obstacle $why) use ($stack, $session, $reads): WhatTheyTurnedOutToHaveWatched {
                    $this->letGoOfTheSession($why, $stack, $session);

                    return $reads->met($why);
                },
            ),
            notHeld: $reads->signedOut(...),
        );
    }
}
