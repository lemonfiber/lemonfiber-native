<?php

declare(strict_types=1);

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use Tests\Support\Tree;

/** The expectations Pest holds once for all they are given, so their denial passes as soon as one is absent. */
const HOLDS_ONLY_ALL_TOGETHER = ['toContain', 'toContainEqual', 'toHaveKeys'];

/** Whether a call is a denial of what Pest holds only all together. */
function deniesAllTogether(MethodCall $call): bool
{
    return $call->var instanceof PropertyFetch
        && $call->var->name instanceof Identifier
        && $call->var->name->name === 'not'
        && $call->name instanceof Identifier
        && in_array($call->name->name, HOLDS_ONLY_ALL_TOGETHER, strict: true);
}

/** Whether a call names one thing: no second, no spread and no list of keys. */
function namesOneThing(MethodCall $call): bool
{
    return count($call->args) === 1
        && $call->args[0] instanceof Arg
        && ! $call->args[0]->unpack
        && $call->name instanceof Identifier
        && $call->name->name !== 'toHaveKeys';
}

/**
 * Where a test's source denies several things in one call.
 *
 * @return list<string>
 */
function denialsOfSeveral(string $source, string $file): array
{
    $calls = new NodeFinder()->findInstanceOf(new ParserFactory()->createForNewestSupportedVersion()->parse($source) ?? [], MethodCall::class);
    $several = array_filter($calls, static fn(MethodCall $call): bool => deniesAllTogether($call) && ! namesOneThing($call));

    return array_values(array_map(static fn(MethodCall $call): string => sprintf('%s:%d', $file, $call->getStartLine()), $several));
}

it('denies one thing in each call, since a denial of several passes where one of them is absent', function (): void {
    $found = [];
    $read = 0;

    foreach ([...Tree::filesUnder(Tree::at('tests'), '.php'), ...Tree::filesUnder(Tree::at('app-modules'), 'Test.php')] as $file) {
        $found = [...$found, ...denialsOfSeveral((string) file_get_contents($file), $file)];
        $read++;
    }

    expect($read)->toBeGreaterThan(0)
        ->and($found)->toBe([], "Deny each on its own: `->not->toContain(a)->and(\$said)->not->toContain(b)`. A message is not the second argument of `toContain` either; it is another thing to look for.\n");
});

it('finds a denial of several, a denial with a message, a spread and a denial of keys, and lets one alone pass', function (string $denial, int $found): void {
    expect(denialsOfSeveral(sprintf('<?php expect($said)->%s;', $denial), 'a test'))->toHaveCount($found);
})->with([
    'several' => ["not->toContain('a', 'b')", 1],
    'a message' => ["not->toContain(\$a, sprintf('%s is there', \$a))", 1],
    'a spread' => ['not->toContain(...$all)', 1],
    'keys' => ["not->toHaveKeys(['a', 'b'])", 1],
    'one' => ["not->toContain('a')->not->toContain('b')", 0],
    'several that are there' => ["toContain('a', 'b')", 0],
]);
