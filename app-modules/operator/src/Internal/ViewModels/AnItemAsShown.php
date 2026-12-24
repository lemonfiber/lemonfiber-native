<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One item the subtitle finder tracks, as the stack names it, with the key a fetch for it is asked by.
 *
 * `notOffered` is the key said in place of fetching for it, where it is filed as a kind this app has no word for, or empty.
 */
final readonly class AnItemAsShown
{
    public function __construct(public string $key, public string $said, public string $filedAs, public string|int $id, public int $season, public int $episode, public string $notOffered = '') {}
}
