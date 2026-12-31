<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheServicesThatDidNotStayUp;
use Modules\Operator\Internal\ViewModels\AServiceFellAsShown;

/** Each service that did not stay up, as the template draws it. */
final readonly class HowWhatFellReads
{
    /** @return list<AServiceFellAsShown> */
    public function these(TheServicesThatDidNotStayUp $fell): array
    {
        $shown = [];

        foreach ($fell as $service) {
            $shown[] = new AServiceFellAsShown(
                said: $service->how()->saidOnTheScreen(),
                name: $service->name(),
                disk: $service->disk(),
                wrote: [...$service->wrote()],
            );
        }

        return $shown;
    }
}
