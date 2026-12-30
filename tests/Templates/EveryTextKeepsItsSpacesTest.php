<?php

declare(strict_types=1);

use Tests\Support\Template;

// NativePHP folds every run of spaces in a text into one unless the text says
// otherwise, and a path or a command with one space fewer is another path or
// command. So every text an operator can be shown one in keeps what it is
// given, and what it is given starts and ends where its tag does. A template
// of a member's own screens draws none, and leaves the folding on.

it('keeps the spaces of every text an operator can be shown a path or a command in, and of none a member alone is shown', function (): void {
    $folding = [];

    foreach (Template::all() as $template) {
        preg_match_all('/<native:text\\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/', $template->source, $texts);

        foreach ($texts[0] as $text) {
            if (str_contains($text, 'whitespace-pre-wrap') === str_starts_with($template->path, 'app-modules/household/')) {
                $folding[] = sprintf('%s: %s', $template->path, $text);
            }
        }
    }

    expect($folding)->toBe([]);
});

it('starts and ends every text on the line of its tag, so no template adds a space or a line of its own', function (): void {
    $padded = [];

    foreach (Template::all() as $template) {
        preg_match_all('/<(x-(?:design|operator)::(?:body|note|strong|heading|title|verbatim|emphasis|stamp))\\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*(?<!\/)>(.*?)<\\/\\1>/s', $template->source, $texts, PREG_SET_ORDER);

        foreach ($texts as $text) {
            if (trim($text[2]) !== $text[2]) {
                $padded[] = sprintf('%s: %s', $template->path, trim($text[2]));
            }
        }
    }

    expect($padded)->toBe([]);
});
