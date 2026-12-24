<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Operator\Internal\Listed;
use Modules\Operator\Internal\ViewModels\ALineToSay;
use Modules\Operator\Internal\ViewModels\AServiceWaitingAsShown;
use Modules\Operator\Internal\ViewModels\AWantAsShown;

/**
 * Each service the stack holds back until the operator gives what it needs to start, as every screen that names one draws it.
 *
 * A setting it waits for is named with its choices where it lists them, and
 * what it is for beside it where the stack says; a secret is named, with the
 * name a field for entering it is offered by on a screen that offers one; the
 * service it runs through is named as waiting itself; something the stack names
 * in a word this app has no word for is said as such. None of it carries a value.
 */
final readonly class HowAServiceWaitingReads
{
    /** The catalogue key for a setting it waits for that lists no choices. */
    private const string A_SETTING = 'plugins.waiting.setting';

    /** The catalogue key for a setting it waits for, with the values it accepts. */
    private const string A_CHOICE = 'plugins.waiting.choice';

    /** The catalogue key for a secret it waits for. */
    private const string A_SECRET = 'plugins.waiting.secret';

    /** The catalogue key for the service it runs through. */
    private const string A_SERVICE = 'plugins.waiting.service';

    /** The catalogue key for the service of its plugin it runs beside. */
    private const string A_SERVICE_BESIDE = 'plugins.waiting.beside';

    /**
     * Each one, in the stack's order.
     *
     * @return list<AServiceWaitingAsShown>
     */
    public function these(TheServicesWaiting $waiting): array
    {
        $shown = [];

        foreach ($waiting as $one) {
            $shown[] = $this->one($one);
        }

        return $shown;
    }

    /** One of them. */
    public function one(AServiceWaiting $waiting): AServiceWaitingAsShown
    {
        $wants = [];

        foreach ($waiting as $want) {
            $wants[] = $this->want($want);
        }

        return new AServiceWaitingAsShown($waiting->service(), $waiting->service()->named(), $wants);
    }

    private function want(WhatAServiceWaitsFor $want): AWantAsShown
    {
        $description = $want->description()->shown();

        return $want->either(
            setting: static fn(string $setting, array $choices): AWantAsShown => new AWantAsShown(
                $choices === []
                    ? new ALineToSay(self::A_SETTING, ['setting' => $setting])
                    : new ALineToSay(self::A_CHOICE, ['setting' => $setting, 'choices' => Listed::these(...$choices)]),
                $description,
                '',
            ),
            secret: static fn(string $secret): AWantAsShown => new AWantAsShown(new ALineToSay(self::A_SECRET, ['secret' => $secret]), '', $secret),
            service: static fn(ServiceId $service): AWantAsShown => new AWantAsShown(new ALineToSay(self::A_SERVICE, ['service' => $service->named()]), '', ''),
            beside: static fn(ServiceId $service): AWantAsShown => new AWantAsShown(new ALineToSay(self::A_SERVICE_BESIDE, ['service' => $service->named()]), '', ''),
            something: static fn(): AWantAsShown => new AWantAsShown(new ALineToSay(TheWordsForSomethingElse::SAID, []), '', ''),
        );
    }
}
