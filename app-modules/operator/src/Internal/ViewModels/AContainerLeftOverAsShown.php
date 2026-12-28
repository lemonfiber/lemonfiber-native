<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One container of a service the stack no longer has, as the lines a screen draws. */
final readonly class AContainerLeftOverAsShown
{
    /**
     * @param string $service        the service it ran
     * @param string $removedWith    the command that removes it
     * @param bool   $lostItsNetwork whether it is cut off, having lost the network it ran on
     */
    public function __construct(public string $service, public string $removedWith, public bool $lostItsNetwork) {}
}
