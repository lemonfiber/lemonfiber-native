<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One service in the stack, as the metrics pipeline holds it.
 */
final readonly class AMetricsTarget
{
    private function __construct(
        private string $service,
        private WhetherATargetAnswers $answers,
        private WhenItSays $lastScrape,
        private TheSeriesMissing $missing,
        private int $dropped,
        private string $why,
    ) {}

    public static function scraped(string $service, WhetherATargetAnswers $answers, WhenItSays $lastScrape, TheSeriesMissing $missing, int $dropped, string $why): self
    {
        return new self($service, $answers, $lastScrape, $missing, $dropped, $why);
    }

    /** The service, by its id. */
    public function service(): string
    {
        return $this->service;
    }

    public function answers(): WhetherATargetAnswers
    {
        return $this->answers;
    }

    /** When it was last scraped, where it has been. */
    public function lastScrape(): WhenItSays
    {
        return $this->lastScrape;
    }

    /** Each series it declares that its last scrape did not hold. */
    public function missing(): TheSeriesMissing
    {
        return $this->missing;
    }

    /** How many series past the most a target keeps were dropped today. */
    public function dropped(): int
    {
        return $this->dropped;
    }

    /** Why its last scrape failed, in the stack's words; empty where it did not. */
    public function why(): string
    {
        return $this->why;
    }
}
