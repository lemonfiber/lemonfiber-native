<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * One thing a member watched: what it is, when they started it and how far through they got.
 */
final readonly class APlayTheyWatched
{
    private function __construct(
        private string $title,
        private Medium $medium,
        private string $series,
        private ?int $season,
        private ?int $episode,
        private Instant $watched,
        private HowFarTheyGot $got,
    ) {}

    /** Something that is not an episode of a series. */
    public static function of(string $title, Medium $medium, Instant $watched, HowFarTheyGot $got): self
    {
        return new self($title, $medium, '', null, null, $watched, $got);
    }

    /** An episode of a series the server did not number. */
    public static function ofAnEpisode(string $title, string $series, Instant $watched, HowFarTheyGot $got): self
    {
        return new self($title, Medium::Episode, $series, null, null, $watched, $got);
    }

    /** An episode the server numbered without a season. */
    public static function ofAnEpisodeNumberedAlone(string $title, string $series, int $episode, Instant $watched, HowFarTheyGot $got): self
    {
        return new self($title, Medium::Episode, $series, null, $episode, $watched, $got);
    }

    /** An episode, by its season and its number in it. */
    public static function ofANumberedEpisode(string $title, string $series, int $season, int $episode, Instant $watched, HowFarTheyGot $got): self
    {
        return new self($title, Medium::Episode, $series, $season, $episode, $watched, $got);
    }

    /** What it is called: an episode's own name where it is one. */
    public function title(): string
    {
        return $this->title;
    }

    public function medium(): Medium
    {
        return $this->medium;
    }

    /** The series an episode belongs to, or empty where it is none. */
    public function series(): string
    {
        return $this->series;
    }

    /**
     * Where an episode falls in its series, as far as the server numbered it.
     *
     * @template R of object
     *
     * @param Closure(): R         $unnumbered not numbered
     * @param Closure(int): R      $alone      the episode's number, in no season
     * @param Closure(int, int): R $numbered   its season and its episode
     *
     * @return R
     */
    public function placed(Closure $unnumbered, Closure $alone, Closure $numbered): object
    {
        return match (true) {
            $this->episode === null => $unnumbered(),
            $this->season === null => $alone($this->episode),
            default => $numbered($this->season, $this->episode),
        };
    }

    /** When they started it. */
    public function watched(): Instant
    {
        return $this->watched;
    }

    public function got(): HowFarTheyGot
    {
        return $this->got;
    }
}
