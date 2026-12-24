<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * One item a subtitle finder tracks, as the stack names it: whether it is filed as a film or a series, the curator's id for it, and the one episode meant where it names one.
 */
final readonly class ASubtitledItem
{
    private function __construct(
        private KindOfTitle $filedAs,
        private CuratorId $id,
        private int $season,
        private int $episode,
        private bool $namesAnEpisode,
    ) {}

    /** The whole title. */
    public static function whole(KindOfTitle $filedAs, CuratorId $id): self
    {
        return new self($filedAs, $id, 0, 0, namesAnEpisode: false);
    }

    /** One episode of the title. */
    public static function episode(KindOfTitle $filedAs, CuratorId $id, int $season, int $episode): self
    {
        return new self($filedAs, $id, $season, $episode, namesAnEpisode: true);
    }

    public function filedAs(): KindOfTitle
    {
        return $this->filedAs;
    }

    /** Whether fetching its subtitles may be offered: not where its kind is one this app has no word for. */
    public function isOffered(): bool
    {
        return TheActItDecides::isOffered($this->filedAs);
    }

    /** This item, to be sent: one filed as a kind this app has no word for is refused before anything is asked. */
    public function toBeSent(): self
    {
        if (! $this->isOffered()) {
            throw NotAWordToSend::for('kind of title');
        }

        return $this;
    }

    /** The curator's own id for it. */
    public function id(): CuratorId
    {
        return $this->id;
    }

    /**
     * Say what happens for the whole title and for one episode of it, and get back what you built.
     *
     * @template TWhole of object
     * @template TEpisode of object
     *
     * @param Closure(): TWhole             $whole
     * @param Closure(int, int): TEpisode   $episode the season, then the episode's number in it
     *
     * @return TWhole|TEpisode
     */
    public function either(Closure $whole, Closure $episode): object
    {
        return $this->namesAnEpisode ? $episode($this->season, $this->episode) : $whole();
    }
}
