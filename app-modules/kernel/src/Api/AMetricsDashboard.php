<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One dashboard generated from the stack, as it stands: each panel that draws nothing, whether its file was changed by hand or is gone since it was last written, and where the web console draws it.
 */
final readonly class AMetricsDashboard
{
    private function __construct(
        private string $name,
        private string $title,
        private ThePanelsDrawingNothing $empty,
        private bool $changedByHand,
        private AnAddressToHand $address,
    ) {}

    public static function standing(string $name, string $title, ThePanelsDrawingNothing $empty, bool $changedByHand, AnAddressToHand $address): self
    {
        return new self($name, $title, $empty, $changedByHand, $address);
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

    /** Where the web console draws it, exactly as the stack sent it, or none where the stack gave no address. */
    public function address(): AnAddressToHand
    {
        return $this->address;
    }
}
