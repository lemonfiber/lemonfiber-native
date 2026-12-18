<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One dashboard generated from the stack, as it stands: each panel that draws nothing, and whether its file was changed by hand or is gone since it was last written.
 */
final readonly class AMetricsDashboard
{
    private function __construct(
        private string $name,
        private string $title,
        private ThePanelsDrawingNothing $empty,
        private bool $changedByHand,
    ) {}

    public static function standing(string $name, string $title, ThePanelsDrawingNothing $empty, bool $changedByHand): self
    {
        return new self($name, $title, $empty, $changedByHand);
    }

    /** What it is named by. */
    public function name(): string
    {
        return $this->name;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function empty(): ThePanelsDrawingNothing
    {
        return $this->empty;
    }

    /** Whether its file was changed by hand, or is gone, since it was last written. */
    public function wasChangedByHand(): bool
    {
        return $this->changedByHand;
    }
}
