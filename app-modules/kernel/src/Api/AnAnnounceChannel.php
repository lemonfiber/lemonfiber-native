<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One announce channel: the network it is on, its name, the tracker it announces, whether it is connected and when it last delivered a line.
 */
final readonly class AnAnnounceChannel
{
    private function __construct(private string $network, private string $name, private string $tracker, private HowAChannelStands $stands, private WhenItSays $lastLine) {}

    /** The channel as the stack said it; `$lastLine` is unsaid where it never delivered one. */
    public static function of(string $network, string $name, string $tracker, HowAChannelStands $stands, WhenItSays $lastLine): self
    {
        return new self($network, $name, $tracker, $stands, $lastLine);
    }

    public function network(): string
    {
        return $this->network;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function tracker(): string
    {
        return $this->tracker;
    }

    public function stands(): HowAChannelStands
    {
        return $this->stands;
    }

    public function lastLine(): WhenItSays
    {
        return $this->lastLine;
    }
}
