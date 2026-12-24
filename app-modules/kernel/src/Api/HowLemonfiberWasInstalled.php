<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * How the running copy of lemonfiber got onto its machine, as the stack tells it.
 *
 * What decides who can replace it: a copy a package manager put there is that
 * tool's to replace. *Could not tell* is a case of its own and is never read as
 * one lemonfiber can replace.
 */
enum HowLemonfiberWasInstalled: string implements AWordFromTheStack
{
    case Homebrew = 'homebrew';
    case Scoop = 'scoop';
    case Winget = 'winget';
    case Cargo = 'cargo';

    /** A distribution's own package manager. */
    case Distribution = 'distribution';

    /** lemonfiber's own installer. */
    case Installer = 'installer';

    /** lemonfiber's own container image, so a newer image replaces it. */
    case Image = 'image';

    /** Somewhere the stack recognises as none of the above. */
    case Elsewhere = 'elsewhere';

    /** The stack could not tell. */
    case Untellable = 'untellable';

    /** A way of installing the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Homebrew, self::Scoop, self::Winget, self::Cargo, self::Distribution, self::Installer, self::Image, self::Elsewhere, self::Untellable => sprintf('stacks.itself.installed.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
