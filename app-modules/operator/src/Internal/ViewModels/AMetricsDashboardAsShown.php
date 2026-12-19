<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One dashboard generated from the stack, flattened for a template.
 */
final readonly class AMetricsDashboardAsShown
{
    /**
     * @param string           $name          what it is named by
     * @param string           $title         what it is titled
     * @param list<string>     $empty         each panel that draws nothing from the store, by its title
     * @param bool             $changedByHand whether its file was changed by hand, or is gone, since it was last written
     * @param string           $tone          how it reads at a glance
     * @param string           $address       where the web console draws it, exactly as the stack sent it, or empty where it sent none
     * @param list<list<bool>> $squares       the address as a code another device scans, dark where true; none where there is no address or no code of it
     */
    public function __construct(
        public string $name,
        public string $title,
        public array $empty,
        public bool $changedByHand,
        public string $tone,
        public string $address,
        public array $squares,
    ) {}
}
