<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** The services an act could not stop again after a proof owed them did not hold, under the one reason the stack gave for them. */
final readonly class TheServicesLeftRunningAsShown
{
    /**
     * @param string       $because  why they could not be stopped, in the stack's words
     * @param list<string> $services each service still running, by its name
     */
    public function __construct(
        public string $because,
        public array $services,
    ) {}
}
