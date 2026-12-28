<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One service of a plugin an update moves to another version, flattened to a line. */
final readonly class AVersionStepAsShown
{
    /**
     * @param string $service the service that moves
     * @param string $from    the version it runs
     * @param string $to      the version the update moves it to
     * @param string $refusal why the stack will not take it, in its words, or empty where it will
     */
    public function __construct(
        public string $service,
        public string $from,
        public string $to,
        public string $refusal,
    ) {}
}
