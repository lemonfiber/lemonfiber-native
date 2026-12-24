<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/** The form a starting file's placeholder writes its secret's value in. */
#[DecidesAnAct]
enum APlaceholderForm: string implements AWordFromTheStack
{
    case Plain = 'plain';
    case Pbkdf2 = 'pbkdf2';

    /** A word the stack sends that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Plain, self::Pbkdf2 => sprintf('plugins.placeholder_form.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
