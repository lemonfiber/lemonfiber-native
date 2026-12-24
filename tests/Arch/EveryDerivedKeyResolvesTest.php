<?php

declare(strict_types=1);

use Modules\Connection\Api\HowThePairingWent;
use Modules\Connection\Api\HowTheSignInWent;
use Modules\Connection\Api\WhereTheCodeGot;
use Modules\Kernel\Api\Category;
use Modules\Kernel\Api\Conclusion;
use Modules\Kernel\Api\HowItWasRead;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhyNothingWasScanned;
use Modules\Operator\Internal\WhereTheFirstRunIs;
use Tests\Support\Catalogue;
use Tests\Support\TheKeysEnumsDerive;
use Tests\Support\Tree;

// `L7`'s blind half — the keys no regex can see.
//
// `EveryKeyTheAppNamesResolvesTest` reads catalogue keys out of the *text* of
// the sources, which is the right way to catch the ones nothing executes. It
// says, correctly, that the cure for a mistyped literal is usually to derive the
// key from a closed set instead — `Permission::reason()` builds
// `device.camera_reason` from the case, so there is one spelling and it cannot
// drift.
//
// Taking that cure removes the key from L7's sight. `sprintf('connection.%s',
// $this->value)` matches none of its three patterns, so an enum that gained a
// case and no catalogue line would pass every rule in the suite and show the
// operator `connection.the_new_case` on the glass.
//
// So each enum that builds its own keys is asked here, the way
// `PermissionsAreExplainedTest` asks it of `Permission`: every case, every
// locale, a line that is there and is not empty. The keys come from the case
// rather than being rebuilt in this file — a rule that builds its own copy of a
// key is a rule that can pass while the screen shows the key itself.
//
// **Adding an enum to the table in `TheKeysEnumsDerive` is the maintenance this asks for**, and it
// is deliberately a table rather than a scan: a scan would have to guess which
// methods return keys, and guessing wrong in the quiet direction is a rule that
// silently stops covering something.

// L7 — every catalogue key the application names is a key the catalogue holds
it('every key an enum builds for itself is a line the catalogue holds', function (): void {
    $missing = [];
    $asked = [];

    foreach (Catalogue::locales() as $locale) {
        $lines = Catalogue::all($locale);

        foreach (TheKeysEnumsDerive::all() as $enum => $keys) {
            foreach ($keys as $key) {
                $asked[] = sprintf('%s — %s', $key, $locale);

                if (($lines[$key] ?? '') === '') {
                    $missing[] = sprintf('%s — %s (%s)', $key, $locale, $enum);
                }
            }
        }
    }

    // Every entry in the table goes through one helper, so the helper handing
    // back no keys leaves the whole rule asking the catalogue nothing — and a
    // catalogue asked nothing is a catalogue with nothing missing from it.
    // The locale list is not the risk here: it raises where it is empty.
    expect($asked)->not->toBe([], 'no key was asked of any locale, so this rule read nothing');

    sort($missing);

    expect($missing)->toBe([], sprintf(
        "These keys are built from a case and have no line behind them:\n  %s\n\n"
        . 'A derived key cannot be mistyped, which is why deriving it is the cure L7 '
        . 'recommends — but it can be built for a case nobody wrote a sentence for, and '
        . 'no regex over the sources can see that. The operator is shown the key. '
        . "Add the line to every locale under `lang/<locale>/`.\n",
        implode("\n  ", $missing),
    ));
});

it('a case value is the catalogue stem, so the two cannot drift apart', function (): void {
    // The property that makes the derivation worth having. Asserted rather than
    // assumed, because an enum could build `connection.<name>` from something
    // other than its own value — a `match`, a second table, a transformation —
    // and then be exactly the two-spellings-of-one-name this pattern removes.
    foreach (HowTheSignInWent::cases() as $went) {
        expect($went->said())->toBe(sprintf('connection.%s', $went->value), $went->name)
            ->and($went->remedy())->toBe(sprintf('connection.%s_action', $went->value), $went->name);
    }

    foreach (HowThePairingWent::cases() as $went) {
        // `NotYet` is exempt for the reason the table above gives: an outcome
        // cannot say what a screen is for, so it has no key and must not be
        // asked for one.
        if ($went->isNotYet()) {
            continue;
        }

        expect($went->said())->toBe(sprintf('connection.%s', $went->value), $went->name)
            ->and($went->remedy())->toBe(sprintf('connection.%s_action', $went->value), $went->name);
    }

    foreach (HowItWasRead::cases() as $road) {
        expect($road->askedFor())->toBe(sprintf('connection.%s_the_code', $road->value), $road->name)
            ->and($road->howToStart())->toBe(sprintf('connection.%s_the_code_action', $road->value), $road->name);
    }

    foreach (WhereTheCodeGot::cases() as $got) {
        expect($got->saidUnderTheField())->toBe(sprintf('connection.the_code_is_%s', $got->value), $got->name);
    }

    // A set's case for a word this app has no word for is said in the words every such case shares.
    foreach (Conclusion::cases() as $conclusion) {
        expect($conclusion->saidOnTheScreen())
            ->toBe($conclusion === Conclusion::Something ? TheWordsForSomethingElse::SAID : sprintf('health.conclusion.%s', $conclusion->value), $conclusion->name);
    }

    foreach (Category::cases() as $category) {
        expect($category->saidOnTheScreen())
            ->toBe($category === Category::Something ? TheWordsForSomethingElse::SAID : sprintf('health.category.%s', $category->value), $category->name);
    }

    foreach (WhyNothingWasScanned::cases() as $why) {
        expect($why->saidOnTheScreen())->toBe(sprintf('connection.%s', $why->value), $why->name)
            ->and($why->remedy())->toBe(sprintf('connection.%s_action', $why->value), $why->name);
    }

    // The local-network step reads the permission's own sentences rather than
    // a copy of them under `onboarding.`, so it is the one step not derived.
    foreach (array_filter(WhereTheFirstRunIs::cases(), static fn(WhereTheFirstRunIs $at): bool => $at !== WhereTheFirstRunIs::TheLocalNetwork) as $at) {
        expect($at->said())->toBe(sprintf('onboarding.%s', $at->value), $at->name)
            ->and($at->explained())->toBe(sprintf('onboarding.%s_explained', $at->value), $at->name);
    }
});

/**
 * The one enum a source file declares, fully qualified. Named for this file.
 *
 * By text rather than by loading the file, because the scan below runs over
 * every module's sources and requiring them would make a rule about catalogue
 * keys depend on every one of them being loadable in this process.
 */
function theEnumDeclaredIn(string $source): ?string
{
    if (preg_match('/^namespace ([^;]+);/m', $source, $under) !== 1) {
        return null;
    }

    if (preg_match('/^enum (\\w+)/m', $source, $called) !== 1) {
        return null;
    }

    return sprintf('%s\\%s', $under[1], $called[1]);
}

// L7 — every catalogue key the application names is a key the catalogue holds
it('every enum that builds a catalogue key is in the table', function (): void {
    // The gap the table's own comment leaves open. `TheKeysEnumsDerive::all()` is
    // maintained by hand for a good reason — a scan would have to guess which
    // methods return keys — but an enum written after the table and never added
    // to it is invisible to every rule in this suite, including the one above.
    //
    // `Waiting` was exactly that: seven cases each building `household.<value>`
    // against a catalogue file that did not exist, passing the whole suite. So
    // the scan does not try to guess *which* keys an enum builds — that is what
    // the table is for — it only asks whether an enum that plainly builds one
    // has been written down at all.
    $stems = array_map(
        static fn(string $file): string => basename($file, '.php'),
        Catalogue::groupFiles(Catalogue::locales()[0]),
    );

    // Anything between the group and the placeholder, because a key may be
    // nested: `Undoing` builds `health.undoing.%s` and `WhatBecameOfIt` builds
    // `health.mended.%s`, and a pattern demanding the placeholder immediately
    // after the group saw neither. That is the same under-approximation the
    // catalogue mirror had with hyphens, in the same unsafe direction — a rule
    // that cannot see an enum reports it as absent, and absent here means
    // nobody checks its lines exist.
    $building = sprintf("/sprintf\\(\n?\\s*'(%s)\\.[a-z0-9_.-]*%%s/", implode('|', array_map(preg_quote(...), $stems)));
    $asked = array_keys(TheKeysEnumsDerive::all());
    $missing = [];
    $found = [];

    // The pattern is built out of the catalogue's own file names, so a locale
    // directory that moved leaves it with an empty alternation that matches no
    // enum at all — and an enum this scan cannot see is reported as absent,
    // which here means nobody checks its lines exist.
    expect($stems)->not->toBe([], 'the catalogue holds no file, so the pattern below matches nothing');

    foreach (Tree::filesUnder(Tree::at('app-modules'), '.php') as $file) {
        $source = file_get_contents($file);

        if ($source === false || preg_match('/^enum \w+/m', $source) !== 1) {
            continue;
        }

        if (preg_match($building, $source) !== 1) {
            continue;
        }

        $found[] = $file;
        $name = theEnumDeclaredIn($source);

        if ($name !== null && ! in_array($name, $asked, strict: true)) {
            $missing[] = $name;
        }
    }

    expect($found)->not->toBe([], 'no enum builds a catalogue key, so this rule read nothing');

    sort($missing);

    expect($missing)->toBe([], sprintf(
        "These enums build a catalogue key and are not in `TheKeysEnumsDerive::all()`:\n  %s\n\n"
        . 'Until one is listed there, nothing checks that the lines it names exist — it '
        . 'can ship with no catalogue entry at all and the operator is shown the key. '
        . "Add an entry naming every key each case builds.\n",
        implode("\n  ", $missing),
    ));
});
