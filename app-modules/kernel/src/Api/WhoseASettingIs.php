<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/**
 * Whose a setting or a secret is: the core's, a namespace's, or an owner this app has no word for.
 */
final readonly class WhoseASettingIs
{
    private function __construct(private string $namespace, private bool $named = true) {}

    /** The core's own. */
    public static function theCores(): self
    {
        return new self('');
    }

    /** A plugin's or a stack service's, by its namespace; a blank one is refused. */
    public static function theNamespaces(string $namespace): self
    {
        if (trim($namespace) === '') {
            throw SettingSaysNothing::about('namespace');
        }

        return new self(trim($namespace));
    }

    /** An owner the stack names in a word this app has no word for. */
    public static function unnamed(): self
    {
        return new self('', named: false);
    }

    /** Whether this is the same owner as that one; an owner this app has no word for is the same as none. */
    public function is(self $other): bool
    {
        return $this->named && $other->named && $this->namespace === $other->namespace;
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template T of object
     *
     * @param Closure(): T       $core
     * @param Closure(string): T $namespace
     * @param Closure(): T       $unnamed
     *
     * @return T
     */
    public function either(Closure $core, Closure $namespace, Closure $unnamed): object
    {
        return match (true) {
            ! $this->named => $unnamed(),
            $this->namespace === '' => $core(),
            default => $namespace($this->namespace),
        };
    }
}
