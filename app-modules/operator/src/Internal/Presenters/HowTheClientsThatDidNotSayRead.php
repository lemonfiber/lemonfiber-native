<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheClientsThatDidNotSay;
use Modules\Operator\Internal\ViewModels\ALineToSay;

/** The download clients that did not say what they are downloading, each as the line that names it and says why. */
final readonly class HowTheClientsThatDidNotSayRead
{
    /** @return list<ALineToSay> */
    public function these(TheClientsThatDidNotSay $clients): array
    {
        $lines = [];

        foreach ($clients as $client) {
            $lines[] = new ALineToSay($client->why->saidOnTheScreen(), ['service' => $client->service->named()]);
        }

        return $lines;
    }
}
