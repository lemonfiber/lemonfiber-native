<?php

declare(strict_types=1);

namespace Modules\Household\Internal\ViewModels;

use Modules\Kernel\Api\Language;
use Modules\Kernel\Api\TheHousesSubtitleLanguages;

/**
 * The household's subtitle languages a member may flag a subtitle in, each by the name the house gives it.
 *
 * None where the house does not offer flagging, names no language, or could
 * not be asked.
 */
final readonly class TheLanguagesToFlagIn
{
    private const string IN = 'household.subtitle_flag.in';

    /** @param list<AChoiceAsShown> $each */
    private function __construct(public array $each) {}

    /** The languages the house named, in its order. */
    public static function of(TheHousesSubtitleLanguages $offered): self
    {
        $each = [];

        foreach ($offered as $language) {
            $each[] = new AChoiceAsShown(said: self::IN, word: $language->value, chosen: false, named: $language->englishName());
        }

        return new self($each);
    }

    /** Nothing to flag in. */
    public static function none(): self
    {
        return new self([]);
    }

    /** The language `$word` names, where it is one of these; none otherwise. */
    public function named(string $word): ?Language
    {
        foreach ($this->each as $offered) {
            if ($offered->word === $word) {
                return Language::from($word);
            }
        }

        return null;
    }
}
