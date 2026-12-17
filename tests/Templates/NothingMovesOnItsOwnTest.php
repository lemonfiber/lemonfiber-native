<?php

declare(strict_types=1);

use Tests\Support\Template;

// Under reduced motion nothing plays or advances on its own.
//
// The platform stops what it draws: Compose on Android through the system's
// animator duration scale, and the reduced-motion patch on iOS. What is left is
// what a template asks for itself. No template asks an element to animate, and
// every activity indicator carries the words iOS draws in its place.

/**
 * The props through which NativePHP animates an element.
 *
 * A transform alone places an element and moves nothing: NativePHP animates one
 * only where `animate-duration` or `animate-loop` asks it to.
 */
const WHAT_ANIMATES_AN_ELEMENT = [
    'animate-delay', 'animate-duration', 'animate-easing', 'animate-loop',
    'content-transition', 'press-scale', 'press-translate-y',
];

/**
 * Every element a template asks to animate, and every indicator with no words, as `path:line`.
 *
 * Named for this file: the root suites share one namespace (G10).
 *
 * @return list<string>
 */
function whatMovesOnItsOwn(): array
{
    $moving = [];
    $prop = sprintf('/(?:^|\s):?(?:%s)=/', implode('|', array_map(static fn(string $name): string => preg_quote($name, '/'), WHAT_ANIMATES_AN_ELEMENT)));

    foreach (Template::all() as $template) {
        foreach ($template->elements() as $element) {
            $wordless = $element['tag'] === 'activity-indicator' && ! str_contains($element['attributes'], 'a11y-label=');

            if ($wordless || preg_match($prop, $element['attributes']) === 1) {
                $moving[] = sprintf('%s:%d', $template->path, $element['line']);
            }
        }
    }

    sort($moving);

    return $moving;
}

it('finds an activity indicator to judge', function (): void {
    $indicating = array_filter(
        Template::all(),
        static fn(Template $template): bool => str_contains($template->source, '<native:activity-indicator'),
    );

    expect($indicating)->not->toBe([]);
});

it('asks nothing to move on its own, and gives every indicator its words', function (): void {
    expect(whatMovesOnItsOwn())->toBe([], sprintf(
        "These animate of their own accord, or leave reduced motion with an indicator that says nothing:\n  %s\n\n"
        . 'Under reduced motion nothing plays or advances on its own (DES-R34): ask no element to animate, '
        . 'and give an activity indicator an `a11y-label`, which iOS draws in place of the spinner.',
        implode("\n  ", whatMovesOnItsOwn()),
    ));
});
