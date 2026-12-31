<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/** How many files stand for a title and how large they are, or that the number is not known. */
final readonly class TheFilesHeld
{
    private function __construct(private ?int $files, private AnAmountOfRoom $size, private string $why) {}

    /** This many files, whose size may be unread; a count below nothing is refused. */
    public static function counted(int $files, AnAmountOfRoom $size): self
    {
        return $files < 0 ? throw UndoSaysNothing::about('files') : new self($files, $size, '');
    }

    /** No number, with why where the stack said, or empty. */
    public static function uncounted(string $why): self
    {
        return new self(null, AnAmountOfRoom::unread(), trim($why));
    }

    /**
     * Say what happens in both cases, and get back what you built.
     *
     * @template T of object
     *
     * @param Closure(int, AnAmountOfRoom): T $counted
     * @param Closure(string): T              $uncounted
     *
     * @return T
     */
    public function either(Closure $counted, Closure $uncounted): object
    {
        return $this->files === null ? $uncounted($this->why) : $counted($this->files, $this->size);
    }
}
