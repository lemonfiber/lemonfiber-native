<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/** What handing a command to the machine does to it as it stands, which decides how the one act is worded. */
enum WhatAnInstallDoes: string
{
    /** It keeps it running from now on. */
    case Keeps = 'install';

    /** It starts one that is installed and not running. */
    case Starts = 'start';

    /** It stops and starts one that stopped doing its work. */
    case Restarts = 'restart';

    /** The key for the control that offers it, which takes the command's `:name`. */
    public function offeredOnTheScreen(): string
    {
        return sprintf('stacks.handing_over.%s', $this->value);
    }

    /** The key for the question asked before it is sent, which takes the command's `:name`. */
    public function askedOnTheScreen(): string
    {
        return sprintf('stacks.handing_over_asked.%s', $this->value);
    }

    /** The key for what it does to the machine, said beside that question, which takes the command's `:name`. */
    public function meansOnTheScreen(): string
    {
        return sprintf('stacks.handing_over_means.%s', $this->value);
    }
}
