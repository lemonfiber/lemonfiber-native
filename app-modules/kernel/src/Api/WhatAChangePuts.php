<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/** What one change an install makes puts at its path: a directory, a whole document, a key minted for the plugin, a service's secrets, a starting file, or an adapter's upstream credentials. */
#[DecidesAnAct]
enum WhatAChangePuts: string implements AWordFromTheStack
{
    case Directory = 'directory';
    case Document = 'document';
    case Key = 'key';
    case Secrets = 'secrets';
    case Starting = 'starting';
    case Upstream = 'upstream';

    /** A word the stack sends that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** What it puts, as a catalogue key. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Directory, self::Document, self::Key, self::Secrets, self::Starting, self::Upstream => sprintf('plugins.puts.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
