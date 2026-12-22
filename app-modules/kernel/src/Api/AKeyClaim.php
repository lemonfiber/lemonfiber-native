<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * A key minted as a claim: the link that collects it once, and when that lapses.
 *
 * The link is shown as the stack gave it and is never built, changed or kept here.
 * Whoever follows it collects the key, so it never leaves this process:
 * `serialize()` is refused and a dump says what it is and not where it leads.
 */
final readonly class AKeyClaim
{
    /** What a dump shows in place of the link. */
    private const string HIDDEN = '(a link that collects a key, hidden)';

    private function __construct(private AKeysName $name, private string $link, private AMomentAsWritten $lapses) {}

    /**
     * What a dump shows: the key's name, and the link hidden.
     *
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['name' => $this->name->shown(), 'link' => self::HIDDEN];
    }

    /**
     * What `serialize()` writes, which is nothing.
     *
     * @return array<string, never>
     */
    public function __serialize(): array
    {
        throw MustNotLeaveThisProcess::aKeyClaim();
    }

    /**
     * What `unserialize()` reads, which is nothing either.
     *
     * @param array<string, never> $data
     */
    public function __unserialize(array $data): void
    {
        throw MustNotLeaveThisProcess::aKeyClaim();
    }

    public static function of(AKeysName $name, string $link, AMomentAsWritten $lapses): self
    {
        if (trim($link) === '') {
            throw KeySaysNothing::about('link');
        }

        return new self($name, $link, $lapses);
    }

    /** The key's name. */
    public function name(): AKeysName
    {
        return $this->name;
    }

    /** What a code of it carries, which is the link that collects the key, as the stack gave it. */
    public function carried(): string
    {
        return $this->link;
    }

    /** When the link lapses. */
    public function lapses(): AMomentAsWritten
    {
        return $this->lapses;
    }
}
