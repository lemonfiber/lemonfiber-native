<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** The question put before a command is handed over or taken back, as a screen draws it. */
final readonly class WhatIsAskedOfACommand
{
    /**
     * @param string       $said      the key for the question, taking `:name`
     * @param string       $meansSaid the key for what it does to the machine, taking `:name`
     * @param list<string> $guards    the forms a guard goes on guarding, or none where it guards none or is taken back
     * @param bool         $unguarded whether the data drive is not guarded while it is stopped
     * @param bool         $asksWhichForms whether the forms it is to watch over are chosen before the yes
     */
    public function __construct(
        public string $said,
        public string $meansSaid,
        public array $guards,
        public bool $unguarded,
        public bool $asksWhichForms,
    ) {}
}
