<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The renderer settled in the stack, which draws the dashboards, with each dashboard it holds that is not as generated; or none settled.
 */
final readonly class WhoDrawsTheDashboards
{
    private function __construct(private string $plugin, private TheDashboardsNamed $notAsGenerated) {}

    /** No renderer is settled, so nothing draws the dashboards. */
    public static function nobody(): self
    {
        return new self('', TheDashboardsNamed::of());
    }

    /** That plugin fills the renderer, holding those dashboards outside the generated ones, changed from them, or not at all. */
    public static function thePlugin(string $plugin, TheDashboardsNamed $notAsGenerated): self
    {
        return new self($plugin, $notAsGenerated);
    }

    public function isSettled(): bool
    {
        return $this->plugin !== '';
    }

    /** The plugin filling the renderer, by its id; empty where none is settled. */
    public function plugin(): string
    {
        return $this->plugin;
    }

    /** Each dashboard it held outside the generated ones, changed from them, or did not hold, as its last proof found. */
    public function notAsGenerated(): TheDashboardsNamed
    {
        return $this->notAsGenerated;
    }
}
