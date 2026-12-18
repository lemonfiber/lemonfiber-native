<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * The renderer that draws the dashboards, flattened for a template.
 */
final readonly class WhoDrawsTheDashboardsAsShown
{
    /**
     * @param string       $plugin         the plugin filling the renderer, or empty where none is settled
     * @param list<string> $notAsGenerated each dashboard it holds that is not as generated, by its name
     */
    public function __construct(public string $plugin, public array $notAsGenerated) {}
}
