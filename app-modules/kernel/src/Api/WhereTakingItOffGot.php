<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * Whether taking lemonfiber off removed anything on this run, and what became of it.
 *
 * Four states. **Surveyed** is a reading and nothing removed. **Rehearsed** is
 * the tier and the reading agreed to with nothing touched. **Complete** is
 * everything the reading named as going gone, and **partial** is some of it
 * left, each named with how to finish by hand. Partial is never complete, and
 * both say which credentials they destroyed.
 */
final readonly class WhereTakingItOffGot
{
    /**
     * What was gone and which credentials went with it travel as one pair,
     * because a run removed both or neither.
     *
     * @param array{NamedOnTheManifest, NamedOnTheManifest}|null $removed
     */
    private function __construct(
        private bool $surveyed,
        private ?array $removed = null,
        private ?WhatWasLeftBehind $left = null,
        private WhereTheUninstallStands $said = WhereTheUninstallStands::Surveyed,
        private ?TheBackupsThatStay $backups = null,
        private ?TheRunsStillGoing $stillGoing = null,
        private bool $uncopied = false,
    ) {}

    /** Everything is listed with its size, and nothing has been removed. */
    public static function surveyed(): self
    {
        return new self(surveyed: true);
    }

    /** The tier and the reading were agreed to, and this run changed nothing. */
    public static function rehearsed(): self
    {
        return new self(surveyed: false);
    }

    /** Everything the reading named as going is gone. */
    public static function complete(NamedOnTheManifest $gone, NamedOnTheManifest $credentials): self
    {
        return new self(surveyed: false, removed: [$gone, $credentials]);
    }

    /** Some of it could not be removed, and this is what is left. */
    public static function partial(NamedOnTheManifest $gone, NamedOnTheManifest $credentials, WhatWasLeftBehind $left): self
    {
        return new self(surveyed: false, removed: [$gone, $credentials], left: $left);
    }

    /** Where the stack said it got in a word this app has no word for: not a reading, and nothing named as removed. */
    public static function unsaid(): self
    {
        return new self(surveyed: false, said: WhereTheUninstallStands::Something);
    }

    /** The same, having left these backups. */
    public function leaving(TheBackupsThatStay $backups): self
    {
        return new self($this->surveyed, $this->removed, $this->left, $this->said, $backups, $this->stillGoing, $this->uncopied);
    }

    /** The same, with each scheduled run that goes on after the services were stopped. */
    public function goingOn(TheRunsStillGoing $runs): self
    {
        return new self($this->surveyed, $this->removed, $this->left, $this->said, $this->backups, $runs, $this->uncopied);
    }

    /** Each scheduled run that goes on until it ends by itself. */
    public function stillGoing(): TheRunsStillGoing
    {
        return $this->stillGoing ?? TheRunsStillGoing::these();
    }

    /** The backups it left, or none where the stack said nothing of them. */
    public function backups(): TheBackupsThatStay
    {
        return $this->backups ?? TheBackupsThatStay::none();
    }

    /** The same, with no copy made of the configuration it destroyed. */
    public function withoutACopy(): self
    {
        return new self($this->surveyed, $this->removed, $this->left, $this->said, $this->backups, $this->stillGoing, uncopied: true);
    }

    /** Whether it destroyed configuration no copy was made of. */
    public function madeNoCopy(): bool
    {
        return $this->uncopied;
    }

    /** Whether this is a reading, which is the only answer a removal can be agreed against. */
    public function isAReading(): bool
    {
        return $this->surveyed;
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template TSurveyed of object
     * @template TRehearsed of object
     * @template TComplete of object
     * @template TPartial of object
     * @template TSomething of object
     *
     * @param Closure(): TSurveyed                                                  $surveyed
     * @param Closure(): TRehearsed                                                 $rehearsed
     * @param Closure(NamedOnTheManifest, NamedOnTheManifest): TComplete            $complete
     * @param Closure(NamedOnTheManifest, NamedOnTheManifest, WhatWasLeftBehind): TPartial $partial
     * @param Closure(): TSomething                                                 $something
     *
     * @return TSurveyed|TRehearsed|TComplete|TPartial|TSomething
     */
    public function either(Closure $surveyed, Closure $rehearsed, Closure $complete, Closure $partial, Closure $something): object
    {
        $removed = $this->removed;

        return match (true) {
            $this->said === WhereTheUninstallStands::Something => $something(),
            $this->surveyed => $surveyed(),
            $removed === null => $rehearsed(),
            $this->left instanceof WhatWasLeftBehind => $partial($removed[0], $removed[1], $this->left),
            default => $complete($removed[0], $removed[1]),
        };
    }
}
