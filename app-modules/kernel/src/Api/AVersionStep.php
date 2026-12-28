<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** One service of a plugin an update moves to another version: from which to which, and whether it can be put back or is refused. */
final readonly class AVersionStep
{
    private function __construct(private ServiceId $service, private string $from, private string $to, private bool $permanent, private string $refusal) {}

    /** The service, the version it runs and the version the update moves it to. */
    public static function of(ServiceId $service, string $from, string $to): self
    {
        return new self($service, $from, $to, permanent: false, refusal: '');
    }

    /** A step the stack will not take, for the reason it gave. */
    public static function refused(ServiceId $service, string $from, string $to, string $why): self
    {
        return new self($service, $from, $to, permanent: false, refusal: $why);
    }

    /** The same step, which nothing puts back. */
    public function permanently(): self
    {
        return new self($this->service, $this->from, $this->to, permanent: true, refusal: $this->refusal);
    }

    /** The service that moves. */
    public function service(): ServiceId
    {
        return $this->service;
    }

    /** The version it runs. */
    public function from(): string
    {
        return $this->from;
    }

    /** The version the update moves it to. */
    public function to(): string
    {
        return $this->to;
    }

    /** Whether nothing puts it back. */
    public function isPermanent(): bool
    {
        return $this->permanent;
    }

    /** Whether the stack will not take it. */
    public function isRefused(): bool
    {
        return $this->refusal !== '';
    }

    /** Why the stack will not take it, in its words, or empty where it will. */
    public function refusal(): string
    {
        return $this->refusal;
    }
}
