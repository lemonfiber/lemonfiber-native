<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** The jobs a machine keeps running for lemonfiber, flattened for a template. */
final readonly class TheJobsAsShown
{
    /**
     * @param string             $said the key for what the stack said of them: these go, these stayed, there are none, or they could not be read; empty where there is nothing to say
     * @param list<ARootAsShown> $jobs each by what it does, with the name it is installed under, or why it stays
     */
    public function __construct(public string $said = 'stacks.forget.jobs_unread', public array $jobs = []) {}
}
