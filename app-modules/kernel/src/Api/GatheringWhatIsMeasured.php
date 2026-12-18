<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the metrics screen asks a stack to do.
 */
enum GatheringWhatIsMeasured: string implements AnAction
{
    /** Write the scrape targets and the dashboards again from the stack's definition, putting back what was changed by hand. */
    case Regenerate = 'metrics-regenerate';

    /** Run the pipeline's checks. */
    case Prove = 'metrics-prove';

    public function asked(): string
    {
        return $this->value;
    }
}
