<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * One proof a plugin owes: asked of a service held back until the operator gives what it needs, and owed until one asks it and it holds.
 *
 * Neither passed nor failed. Its title and service are the plugin's declared
 * proof's, and empty where no declared proof carries its id.
 */
final readonly class AProofOwed
{
    private function __construct(
        private string $proof,
        private string $title,
        private string $service,
    ) {}

    /** The proof by its id, with the title and service its declared proof gives where one does; a blank id is refused. */
    public static function of(string $proof, string $title, string $service): self
    {
        if (trim($proof) === '') {
            throw PluginSaysNothing::about('owed');
        }

        return new self(trim($proof), trim($title), trim($service));
    }

    /** Its id. */
    public function proof(): string
    {
        return $this->proof;
    }

    /** What it establishes, in one line, or empty where no declared proof gives it. */
    public function title(): string
    {
        return $this->title;
    }

    /** The service it asks, or empty where no declared proof names it. */
    public function service(): string
    {
        return $this->service;
    }
}
