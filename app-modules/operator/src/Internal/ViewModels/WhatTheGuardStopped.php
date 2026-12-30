<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What a guard that saw the data location go did about it. */
final readonly class WhatTheGuardStopped
{
    /**
     * @param string                $said      the catalogue key for whether it stopped the forms
     * @param list<string>          $forms     the forms it named
     * @param string                $services  each service it stopped, as one list, or empty where it named none
     * @param array<string, string> $unstopped why each service it could not stop is still running, by its name
     * @param array<string, string> $outside   the command that stops each service it left running outside its forms, by its name
     */
    public function __construct(public string $said, public array $forms, public string $services, public array $unstopped, public array $outside) {}
}
