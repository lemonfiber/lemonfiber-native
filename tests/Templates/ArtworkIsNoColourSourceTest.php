<?php

declare(strict_types=1);

use Tests\Support\Template;

// Artwork a stack serves is content, and no colour comes from it.
//
// A poster or backdrop is drawn as a picture and nothing else: every colour a
// screen sets is a theme role, so none can be read off what the picture holds,
// and the picture is the last thing drawn in its stack, so no scrim, text or
// tint is ever laid over it.

/**
 * Every class a template sets that is a colour and not a theme role, as `path: class`.
 *
 * Named for this file: the root suites share one namespace (G10).
 *
 * @return list<string>
 */
function coloursThatAreNoThemeRole(): array
{
    $found = [];

    foreach (Template::all() as $template) {
        $classes = preg_split('/\s+/', implode(' ', $template->classStrings()), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($classes === false ? [] : $classes as $class) {
            if (isAColourThatIsNoThemeRole($class)) {
                $found[] = sprintf('%s: %s', $template->path, $class);
            }
        }
    }

    sort($found);

    return $found;
}

/**
 * Whether a class paints a colour other than a theme role's.
 *
 * Size, alignment and width share the prefixes and name no colour.
 */
function isAColourThatIsNoThemeRole(string $class): bool
{
    if (preg_match('/^(?:bg|text|border|divide|ring|outline|fill|stroke|shadow|from|via|to)-/', $class) !== 1) {
        return false;
    }

    return preg_match('/^(?:bg|text|border|divide)-theme-[a-z-]+$/', $class) !== 1
        && preg_match('/^text-(?:\[\d+(?:\.\d+)?\]|left|center|right|justify)$/', $class) !== 1
        && preg_match('/^(?:border|divide)-(?:\d+|[xytblr](?:-\d+)?)$/', $class) !== 1;
}

/**
 * Every picture something is drawn over, as `path:line`.
 *
 * A picture sits in a stack over the lettering it stands in for, so the stack
 * closes straight after it; anything between the two is drawn on top.
 *
 * @return list<string>
 */
function picturesSomethingIsDrawnOver(): array
{
    $covered = [];

    foreach (Template::all() as $template) {
        preg_match_all('/<native:image\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*\/>/', $template->source, $pictures, PREG_OFFSET_CAPTURE);

        foreach ($pictures[0] as [$picture, $at]) {
            $after = substr($template->source, $at + strlen($picture));

            if (preg_match('/^(?:\s|@endif\b)*<\/native:stack>/', $after) !== 1) {
                $covered[] = sprintf('%s:%d', $template->path, $template->lineAt($at));
            }
        }
    }

    sort($covered);

    return $covered;
}

it('finds artwork to judge', function (): void {
    $pictured = array_filter(
        Template::all(),
        static fn(Template $template): bool => str_contains($template->source, '<native:image'),
    );

    expect($pictured)->not->toBe([]);
});

it('sets every colour from a theme role, so none is taken from a picture', function (): void {
    expect(coloursThatAreNoThemeRole())->toBe([], sprintf(
        "These set a colour that is not a theme role:\n  %s\n\n"
        . 'Every colour is a role with a value in each theme (DES-R31, DES-R33); artwork is content and never a colour source.',
        implode("\n  ", coloursThatAreNoThemeRole()),
    ));
});

it('draws nothing over artwork', function (): void {
    expect(picturesSomethingIsDrawnOver())->toBe([], sprintf(
        "Something is drawn over these pictures:\n  %s\n\n"
        . 'A picture is the last thing in its stack (DES-R31): no scrim, text or tint lies over artwork.',
        implode("\n  ", picturesSomethingIsDrawnOver()),
    ));
});

it('refuses a colour that is not a theme role, and lets size and width pass', function (string $class, bool $refused): void {
    expect(isAColourThatIsNoThemeRole($class))->toBe($refused);
})->with([
    'a theme role' => ['bg-theme-raised', false],
    'a size' => ['text-[12]', false],
    'a bare border' => ['border', false],
    'a border width' => ['border-2', false],
    'a palette colour' => ['bg-black', true],
    'a written colour' => ['text-[#ffcc00]', true],
    'a gradient stop' => ['from-black', true],
    'a shadow' => ['shadow-lg', true],
]);
