<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use function array_filter;
use function array_values;

use Modules\Kernel\Api\Disturbances;
use Modules\Operator\Internal\Presenters\AgoAsShown;

/**
 * What asking a stack what it is running produced, flattened for a template.
 *
 * The sibling of {@see WhatStoppedTurnedOutToBe} and written the same way:
 * {@see \Modules\Operator\Internal\Presenters\HowAListingReads} folds the
 * answer once and the template reads fields, because Blade has no `either()`
 * and cannot be given one.
 *
 * **Three states, and a stack running nothing is one of them.** Everything off
 * is the answer an operator opens this screen to change; a session that has
 * ended is the sign-in screen; an obstacle is its own. Folding the first two
 * together would have a signed-out phone report a house where nothing is
 * running, which is the collapse {@see \Modules\Kernel\Api\WhatIsRunning}
 * refuses one layer up and this one must not rebuild.
 *
 * **A listing the phone kept is drawn whole, and waits.** It came back when it
 * was read, so it is drawn as a listing; what stopped the asking on this frame,
 * where something did, is a fact of its own beside it. Until a fresh listing
 * arrives, every control that would act on the stack is drawn and cannot be
 * used, with how long ago the listing was read beside it.
 */
final readonly class WhatThisStackRunsTurnedOutToBe
{
    /**
     * @param list<WhatOneServiceSays> $services   everything it runs, in the stack's order
     * @param string                   $overall    the key for what it all amounts to, or empty where there is none
     * @param bool                     $isSettling whether anything here becomes something else by itself
     * @param Disturbances|null $disturbs what each verb takes away, as the listing in front of the operator reports it, or null where none came back or the listing is the one the phone kept
     * @param list<string>                 $active  the forms running, as the stack counts them
     * @param list<AServiceLeftOutAsShown> $leftOut the services those forms left out, each with why
     * @param HowTheReadingWent            $askedNow what this frame's asking met, which stands beside a kept listing where the stack did not answer
     * @param AgoAsShown                   $readAgo  how long ago the listing drawn was read, said only where it was kept
     * @param bool                         $waitsForTheStack whether the listing drawn is one the phone kept, so nothing on it can be acted on yet
     * @param list<AServiceWaitingAsShown> $waiting  each service the stack holds back until the operator gives what it needs, none where the listing is kept or did not come back
     * @param list<AServiceMarkedAsShown>           $marked   each service marked because a proof owed it did not hold, left running first, none where the listing is kept or did not come back
     * @param list<AVolumeAsShown> $low each disk the stack says is low, none where the listing is kept or did not come back
     */
    public function __construct(
        public HowTheReadingWent $went,
        public array $services,
        public string $overall,
        public bool $isSettling,
        public ?Disturbances $disturbs,
        public array $active,
        public array $leftOut,
        public HowTheReadingWent $askedNow,
        public AgoAsShown $readAgo,
        public bool $waitsForTheStack,
        public array $waiting = [],
        public array $marked = [],
        public array $low = [],
    ) {}

    /**
     * The same listing, with these services held back.
     *
     * @param list<AServiceWaitingAsShown> $waiting
     */
    public function holdingBack(array $waiting): self
    {
        return new self($this->went, $this->services, $this->overall, $this->isSettling, $this->disturbs, $this->active, $this->leftOut, $this->askedNow, $this->readAgo, $this->waitsForTheStack, $waiting, $this->marked, $this->low);
    }

    /**
     * The same listing, with these services marked; none of them is drawn as waiting.
     *
     * @param list<AServiceMarkedAsShown> $marked
     */
    public function marking(array $marked): self
    {
        $waiting = array_values(array_filter($this->waiting, static fn(AServiceWaitingAsShown $one): bool => !self::markOn($marked, $one->id->named()) instanceof AServiceMarkedAsShown));

        return new self($this->went, $this->services, $this->overall, $this->isSettling, $this->disturbs, $this->active, $this->leftOut, $this->askedNow, $this->readAgo, $this->waitsForTheStack, $waiting, $marked, $this->low);
    }

    /**
     * The same listing, with these disks low.
     *
     * @param list<AVolumeAsShown> $low
     */
    public function runningLowOn(array $low): self
    {
        return new self($this->went, $this->services, $this->overall, $this->isSettling, $this->disturbs, $this->active, $this->leftOut, $this->askedNow, $this->readAgo, $this->waitsForTheStack, $this->waiting, $this->marked, $low);
    }

    /** The mark on the service by this id, or null where it carries none. */
    public function markOnTheService(string $id): ?AServiceMarkedAsShown
    {
        return self::markOn($this->marked, $id);
    }

    /**
     * What it runs, and what it would run and has not got: everything but
     * what nobody asked for.
     *
     * @return list<WhatOneServiceSays>
     */
    public function installed(): array
    {
        return array_values(array_filter($this->services, fn(WhatOneServiceSays $service): bool => $service->isInstalled && !$this->markOnTheService($service->id->named()) instanceof AServiceMarkedAsShown));
    }

    /**
     * What the stack could run and nothing asked for, in the stack's order.
     *
     * Folded away at the foot of the list rather than drawn among it: a row
     * for something nobody wanted, drawn like one that is missing, is a
     * warning about nothing.
     *
     * @return list<WhatOneServiceSays>
     */
    public function notInstalled(): array
    {
        return array_values(array_filter($this->services, static fn(WhatOneServiceSays $service): bool => ! $service->isInstalled));
    }

    /** @param list<AServiceMarkedAsShown> $marked */
    private static function markOn(array $marked, string $id): ?AServiceMarkedAsShown
    {
        foreach ($marked as $mark) {
            if ($mark->id->named() === $id) {
                return $mark;
            }
        }

        return null;
    }
}
