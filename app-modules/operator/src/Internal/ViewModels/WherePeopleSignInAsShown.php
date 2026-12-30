<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** Where people make their account, as the screen draws it where the invitation would stand. */
final readonly class WherePeopleSignInAsShown
{
    /**
     * @param string             $said    the stack's sentence
     * @param string             $address the address as text, or empty where the stack could not say it
     * @param list<list<bool>>   $code    the address as a code, a row of squares at a time, or empty where it could not be drawn
     */
    public function __construct(
        public string $said,
        public string $address,
        public array $code,
    ) {}
}
