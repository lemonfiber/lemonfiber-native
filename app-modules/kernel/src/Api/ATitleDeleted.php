<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/** One title whose files putting a run back deletes: who holds it, what it is, how many files, and what became of them. */
final readonly class ATitleDeleted
{
    private function __construct(
        private string $title,
        private UnitOfTitle $unit,
        private string $curator,
        private TheFilesHeld $held,
        private ?WhatBecameOfTheFiles $became,
    ) {}

    /** A title held by a curator, before that curator is asked; a blank title or curator is refused. */
    public static function held(string $title, UnitOfTitle $unit, string $curator, TheFilesHeld $held): self
    {
        return match ('') {
            trim($title) => throw UndoSaysNothing::about('title'),
            trim($curator) => throw UndoSaysNothing::about('target'),
            default => new self($title, $unit, $curator, $held, null),
        };
    }

    /** The same title, once its curator was asked. */
    public function becoming(WhatBecameOfTheFiles $became): self
    {
        return new self($this->title, $this->unit, $this->curator, $this->held, $became);
    }

    public function title(): string
    {
        return $this->title;
    }

    public function unit(): UnitOfTitle
    {
        return $this->unit;
    }

    /** Whether deleting it may be offered: not where what it is is a word this app has no word for. */
    public function isOffered(): bool
    {
        return TheActItDecides::isOffered($this->unit);
    }

    /** The curator that deletes them. */
    public function curator(): string
    {
        return $this->curator;
    }

    /** What stood for it before. */
    public function files(): TheFilesHeld
    {
        return $this->held;
    }

    /**
     * What became of them, or that its curator was not asked.
     *
     * @template T of object
     *
     * @param Closure(WhatBecameOfTheFiles): T $asked
     * @param Closure(): T                     $notAsked
     *
     * @return T
     */
    public function became(Closure $asked, Closure $notAsked): object
    {
        return $this->became instanceof WhatBecameOfTheFiles ? $asked($this->became) : $notAsked();
    }
}
