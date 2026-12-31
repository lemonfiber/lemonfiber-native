<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * Why a stack would not do what it was asked, in its own words.
 *
 * The problem it answered with: its one-sentence summary, what that means,
 * what it named in `detail`, and every remedy it gave. That is an answer about the
 * work, not a stack that could not be reached, and asking the same again is
 * answered the same way. The summary is the refusal; the meaning and the
 * named part are blank, and the remedies none, where the stack gave none.
 *
 * What was named is carried as {@see WhatTheRefusalNamed}, redacted from every
 * reader but the screen that asked, because it can name a file on the machine.
 */
final readonly class ARefusalInItsWords
{
    private function __construct(
        private string $summary,
        private string $meaning,
        private WhatTheRefusalNamed $named,
        private Remedies $remedies,
        private bool $goesOnAllTheSame,
    ) {}

    /** What the stack said, with every remedy it gave in its order, refused where the summary is blank. */
    public static function said(string $summary, string $meaning, WhatTheRefusalNamed $named, Remedy ...$remedies): self
    {
        $summary = trim($summary);

        if ($summary === '') {
            throw RefusalSaysNothing::about('summary');
        }

        return new self($summary, trim($meaning), $named, Remedies::of(...$remedies), goesOnAllTheSame: false);
    }

    /** The same refusal, of an act the stack carries out all the same on a yes of its own. */
    public function unlessAgreedApart(): self
    {
        return new self($this->summary, $this->meaning, $this->named, $this->remedies, goesOnAllTheSame: true);
    }

    /** Whether the stack carries it out all the same on a yes of its own, apart from the one it refused. */
    public function goesOnAllTheSame(): bool
    {
        return $this->goesOnAllTheSame;
    }

    /** The stack's one sentence. */
    public function summary(): string
    {
        return $this->summary;
    }

    /** What the sentence means, or blank where the stack said no more. */
    public function meaning(): string
    {
        return $this->meaning;
    }

    /** Every way out the stack gives, the likeliest first, or none where it gave none. */
    public function remedies(): Remedies
    {
        return $this->remedies;
    }

    /** What the stack named, for the screen that asked. */
    public function named(): WhatTheRefusalNamed
    {
        return $this->named;
    }
}
