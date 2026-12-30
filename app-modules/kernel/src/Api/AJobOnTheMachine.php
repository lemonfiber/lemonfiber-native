<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** A job the machine keeps running for lemonfiber: the name it is installed under, what it does, and why a removal leaves it where it does. */
final readonly class AJobOnTheMachine
{
    private function __construct(private string $name, private string $what, private string $whyKept) {}

    /** As the stack said it, with an empty reason where the removal takes it; a blank name or a blank purpose is refused. */
    public static function said(string $name, string $what, string $whyKept): self
    {
        foreach (['name' => $name, 'what' => $what] as $which => $said) {
            if (trim($said) === '') {
                throw KeepingSaysNothing::about($which);
            }
        }

        return new self(trim($name), trim($what), trim($whyKept));
    }

    public function name(): string
    {
        return $this->name;
    }

    public function what(): string
    {
        return $this->what;
    }

    /** Why a removal leaves it, in the stack's words, or empty where it takes it. */
    public function whyKept(): string
    {
        return $this->whyKept;
    }
}
