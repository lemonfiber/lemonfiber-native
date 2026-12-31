<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** One service a start brought up that did not stay up: how, what the stack says of its disk, and the last lines it wrote. */
final readonly class AServiceThatDidNotStayUp
{
    private function __construct(private string $name, private HowAServiceFell $how, private string $disk, private TheLastLines $wrote) {}

    /** What it is called in front of an operator, and how it fell; `disk` is empty where the stack says nothing of the disk, and a blank name is refused. */
    public static function called(string $name, HowAServiceFell $how, string $disk, TheLastLines $wrote): self
    {
        if (trim($name) === '') {
            throw AFindingSaysNothing::about('down.name');
        }

        return new self($name, $how, trim($disk), $wrote);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function how(): HowAServiceFell
    {
        return $this->how;
    }

    /** What the stack says of the disk it keeps its files on, or empty. */
    public function disk(): string
    {
        return $this->disk;
    }

    public function wrote(): TheLastLines
    {
        return $this->wrote;
    }
}
