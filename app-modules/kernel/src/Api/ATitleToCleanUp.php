<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One title a cleanup plan holds candidates of, each answered on its own.
 */
final readonly class ATitleToCleanUp
{
    private function __construct(
        private string $curator,
        private CuratorId $id,
        private KindOfTitle $kind,
        private string $title,
        private TheCandidates $candidates,
    ) {}

    public static function of(string $curator, CuratorId $id, KindOfTitle $kind, string $title, TheCandidates $candidates): self
    {
        return new self($curator, $id, $kind, $title, $candidates);
    }

    /** The curator filing it, by its service id. */
    public function curator(): string
    {
        return $this->curator;
    }

    /** The curator's id for it. */
    public function id(): CuratorId
    {
        return $this->id;
    }

    public function kind(): KindOfTitle
    {
        return $this->kind;
    }

    /** Whether removing its files may be agreed to: not where its kind is one this app has no word for. */
    public function isOffered(): bool
    {
        return TheActItDecides::isOffered($this->kind);
    }

    /** What it is called, as the curator holds it. */
    public function title(): string
    {
        return $this->title;
    }

    public function candidates(): TheCandidates
    {
        return $this->candidates;
    }
}
