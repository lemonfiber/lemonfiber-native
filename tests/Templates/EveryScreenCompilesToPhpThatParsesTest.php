<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Native\Mobile\Edge\NativeTagPrecompiler;
use Symfony\Component\Process\Process;
use Tests\Support\Template;

// A screen is Blade, and Blade becomes PHP before anything renders it. Every
// other suite here reads the *template* — that a screen names its controls, that
// each one is operated, that nothing addresses the operator in the wrong person.
// None of them compile it, so none of them can see a template that compiles to
// PHP that does not parse.
//
// That is not a theoretical gap. `@navigate="…"` hands its contents to the
// precompiler as an expression rather than as text, so a Blade echo inside one
// is copied verbatim into generated PHP:
//
//     ::nav('navigate', null, {{ $this->tappingGoesTo($stack) }})
//
// Thirty-two attributes across twelve templates were written that way, which is
// every screen the app has. On a device each one is a `ParseError` at the first
// frame; in the suite each one was green. The device is what found it, and a
// device is the most expensive place to find anything.
//
// The assertion is `php -l` rather than a search for a leftover `{{`, because
// the brace is one way to write PHP that does not parse and the linter is the
// question actually being asked.

/**
 * The compiled form of one template, as the device compiles it.
 *
 * The precompiler only transforms while a native render is in progress, so a
 * test that wants what the device produces has to say so — and put the flag
 * back, because it is static and everything after this renders too.
 */
function compiledAsTheDeviceCompilesIt(string $template): string
{
    $was = NativeTagPrecompiler::setActive(active: true);
    $source = file_get_contents($template);

    try {
        return Blade::compileString(is_string($source) ? $source : '');
    } finally {
        NativeTagPrecompiler::setActive(active: $was);
    }
}

/**
 * What `php -l` says about a compiled screen, or an empty string if it parses.
 *
 * At file scope rather than inside the assertion because {@see Process::run()}
 * declares a checked exception, and a closure that throws one is refused here.
 */
function whatTheLinterMakesOf(string $compiled): string
{
    $scratch = sprintf('%s.php', tempnam(sys_get_temp_dir(), 'compiled'));
    file_put_contents($scratch, $compiled);

    $linted = new Process(['php', '-l', $scratch]);
    $linted->run();

    $said = sprintf('%s%s', $linted->getErrorOutput(), $linted->getOutput());
    $parsed = $linted->isSuccessful();
    unlink($scratch);

    return $parsed ? '' : firstComplaintIn($said, $scratch);
}

/**
 * The linter's complaint, without the scratch path it happened to be written to.
 *
 * The first line is not always the complaint — `php -l` opens with a blank one
 * often enough that taking it by position names the file and nothing else, which
 * is the failure this suite exists to catch rather than commit.
 */
function firstComplaintIn(string $said, string $scratch): string
{
    foreach (explode("\n", $said) as $line) {
        $line = trim(str_replace($scratch, 'the compiled screen', $line));

        if ($line !== '' && ! str_starts_with($line, 'Errors parsing')) {
            return $line;
        }
    }

    return 'php -l refused it and said nothing';
}

/** @return list<string> */
function everyScreenTemplate(): array
{
    // `GLOB_BRACE` rather than one pattern, because a component lives a
    // directory deeper than a screen and a glob that stops at the screens
    // checks everything except the file every screen now goes through.
    $found = glob(
        sprintf('%s/../../app-modules/*/resources/views/{,*/}*.blade.php', __DIR__),
        GLOB_BRACE,
    );

    return $found === false ? [] : $found;
}

it('every screen compiles to PHP that parses', function (): void {
    $refused = [];

    foreach (everyScreenTemplate() as $template) {
        $said = whatTheLinterMakesOf(compiledAsTheDeviceCompilesIt($template));

        if ($said !== '') {
            $refused[] = sprintf('%s: %s', basename($template), $said);
        }
    }

    expect($refused)->toBe([]);
});

it('finds the screens it claims to read', function (): void {
    // A selector that matches nothing passes silently, which is the one way a
    // rule can claim more than it enforces. What caught this glob was it
    // reaching only the screens while the component every screen goes through
    // went unread — so what is asserted is that both directories are in it,
    // which is the property, rather than a total, which is a number somebody
    // edits when a file is added.
    //
    // Compared against the reading every other template rule uses. Two readings
    // that disagree is a state neither can see from its own side, and the one
    // that goes wrong silently is the glob: `Template::all()` walks the tree
    // and this matches a pattern.
    $globbed = array_map(
        basename(...),
        everyScreenTemplate(),
    );

    $walked = [];

    foreach (Template::all() as $template) {
        if (str_starts_with($template->path, 'app-modules/')) {
            $walked[] = basename($template->path);
        }
    }

    sort($globbed);
    sort($walked);

    expect($globbed)->toBe($walked);

    // And a floor under both, so two empty readings cannot agree with each
    // other. The screens alone are twelve.
    expect(count($globbed))->toBeGreaterThan(12);
});

it('refuses a template whose compiled form does not parse', function (): void {
    // The counterfactual, planted rather than described: the exact shape the
    // device reported, compiled through the same path, has to be refused here.
    $scratch = sprintf('%s.blade.php', tempnam(sys_get_temp_dir(), 'screen'));
    file_put_contents($scratch, '<native:button label="x" @navigate="{{ $this->somewhere() }}" />');

    $compiled = compiledAsTheDeviceCompilesIt($scratch);
    unlink($scratch);

    expect($compiled)->toContain('{{')
        ->and(whatTheLinterMakesOf($compiled))->toContain('syntax error');
});

/**
 * What Blade left of a compiled template as text where it should have compiled it: a component tag or a directive it did not know.
 *
 * Both compile to PHP that parses, which is why the linter passes them; on the
 * device the component draws nothing and the directive's branch draws its own
 * source. An event attribute such as `@submit="…"` is the native tag's own and
 * is followed by `=`.
 *
 * @return list<string>
 */
function whatCompilationLeftAsText(string $compiled): array
{
    $text = preg_replace('/<\?php.*?\?>/s', '', $compiled) ?? $compiled;
    $left = [];
    preg_match_all('/<x-[a-z][\w:.-]*|^\s*@[a-zA-Z]+\b(?!=)/m', $text, $found);

    foreach ($found[0] as $leftover) {
        $left[] = trim($leftover);
    }

    return $left;
}

it('compiles every component tag and directive a template writes', function (): void {
    $left = [];

    foreach (everyScreenTemplate() as $template) {
        foreach (whatCompilationLeftAsText(compiledAsTheDeviceCompilesIt($template)) as $leftover) {
            $left[] = sprintf('%s: %s', basename($template), $leftover);
        }
    }

    expect($left)->toBe([]);
});

it('refuses a component tag or a directive left as text', function (): void {
    $scratch = sprintf('%s.blade.php', tempnam(sys_get_temp_dir(), 'screen'));
    file_put_contents($scratch, "@if (\$a)\n    <x-design::note>a</x-design::note>\n@elseunless (\$b)\n    <x-design::note :said=\\\"\$b\\\" />\n@endif\n");

    $left = whatCompilationLeftAsText(compiledAsTheDeviceCompilesIt($scratch));
    unlink($scratch);

    expect($left)->toBe(['@elseunless', '<x-design::note']);
});
