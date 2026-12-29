<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_map;
use function implode;
use function preg_match;
use function sprintf;
use function str_replace;

/**
 * The exact command a stack runs for something it was asked, as one line.
 *
 * Built from the words the stack sent. A word a shell would take apart or read
 * as something else, one with a space in it among them, stands in quotes, so
 * the line copied to a terminal runs what the stack ran.
 */
final readonly class TheCommandLine
{
    /** A word of characters a shell takes as they are. */
    private const string PLAIN = '#^[A-Za-z0-9_@%+=:,./-]+$#D';

    private function __construct(private string $line) {}

    /** The program, then every argument, in the order the stack gave them. */
    public static function of(string $program, string ...$arguments): self
    {
        return new self(implode(' ', array_map(self::quoted(...), [$program, ...$arguments])));
    }

    /** A line the stack wrote whole, kept as it is. */
    public static function written(string $line): self
    {
        return new self($line);
    }

    /** The line as somebody would type it. */
    public function asTyped(): string
    {
        return $this->line;
    }

    private static function quoted(string $word): string
    {
        return preg_match(self::PLAIN, $word) === 1 ? $word : sprintf("'%s'", str_replace("'", "'\\''", $word));
    }
}
