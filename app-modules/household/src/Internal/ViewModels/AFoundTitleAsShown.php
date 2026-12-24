<?php

declare(strict_types=1);

namespace Modules\Household\Internal\ViewModels;

use Modules\Kernel\Api\AFoundTitle;

/**
 * One title on a page of a member's search, as a row: its name, who made it, its year, what it is and how it is known, where it stands, and what its page is opened with.
 *
 * `line`, `kind`, `known` and `stands` are catalogue keys, `known` saying `kind` as the core holds the title; `by` and `year` are empty where the core named none.
 * `pictured` is the source its poster is drawn from, or null where it is lettered.
 * `found` is the title itself, for the road to its page.
 * `notOffered` is the catalogue key said in place of asking for it where its kind or unit is a word this app has no word for, or empty.
 */
final readonly class AFoundTitleAsShown
{
    /** @param array<string, string> $carries what the road hands the title's page, besides its id */
    public function __construct(
        public AFoundTitle $found,
        public string $titled,
        public string $line,
        public string $by,
        public string $year,
        public string $kind,
        public string $known,
        public string $stands,
        public array $carries,
        public ?string $pictured = null,
        public string $notOffered = '',
    ) {}

    /** The same row, where it stands said by another catalogue key. */
    public function standing(string $stands): self
    {
        return new self($this->found, $this->titled, $this->line, $this->by, $this->year, $this->kind, $this->known, $stands, $this->carries, $this->pictured, $this->notOffered);
    }

    /** The same row, its poster drawn from this source. */
    public function pictured(?string $source): self
    {
        return new self($this->found, $this->titled, $this->line, $this->by, $this->year, $this->kind, $this->known, $this->stands, $this->carries, $source, $this->notOffered);
    }
}
