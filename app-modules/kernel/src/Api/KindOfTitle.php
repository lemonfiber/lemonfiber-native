<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether a title a member found is a film, a series, music, books, comics, an audiobook or a podcast, as the core's search names it.
 *
 * The wire's words, held to the contract by `EveryWireValueIsACaseTest`. A
 * search names a title by its id and this kind together, and asking for it or
 * reading its poster names both again.
 *
 * It is carried back to the stack by asking for a title, searching, fetching
 * subtitles and explaining a release, so a kind this app has no word for is
 * shown and none of those is offered for it.
 */
#[DecidesAnAct]
enum KindOfTitle: string implements AWordFromTheStack
{
    /** A film. */
    case Film = 'movies';

    /** A series. */
    case Series = 'tv';

    /** An album or a whole artist. */
    case Music = 'music';

    /** A book, a whole author or a series of books. */
    case Books = 'books';

    /** A comic. */
    case Comics = 'comics';

    /** An audiobook. */
    case Audiobooks = 'audiobooks';

    /** A podcast. */
    case Podcasts = 'podcasts';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key the pattern names for this kind; one this app has no word for says the shared words. */
    public function saidAs(string $pattern): string
    {
        return match ($this) {
            self::Film, self::Series, self::Music, self::Books, self::Comics, self::Audiobooks, self::Podcasts => sprintf($pattern, $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }

    /** The word it is named by in a key that tells one title from another. */
    public function namedInAKey(): string
    {
        return match ($this) {
            self::Film, self::Series, self::Music, self::Books, self::Comics, self::Audiobooks, self::Podcasts => $this->value,
            self::Something => TheWordsForSomethingElse::WORD,
        };
    }
}
