<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** One capability a choice of filler takes along, with what fills it from then on and what fills it now. */
final readonly class AFilledAlong
{
    private function __construct(private Capability $capability, private string $called, private string $was) {}

    /** The capability, what people call the service that fills it from then on, and what fills it now or blank; a blank service is refused. */
    public static function of(Capability $capability, string $called, string $was): self
    {
        if (trim($called) === '') {
            throw FillSaysNothing::about('called');
        }

        return new self($capability, trim($called), trim($was));
    }

    /** What is filled as well. */
    public function capability(): Capability
    {
        return $this->capability;
    }

    /** What people call the service that fills it from then on. */
    public function called(): string
    {
        return $this->called;
    }

    /** What fills it now, or empty where nothing does. */
    public function was(): string
    {
        return $this->was;
    }
}
