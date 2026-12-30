<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function explode;
use function it;

use Modules\Kernel\Api\TheCommandLine;

use function rtrim;

use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

/**
 * Each word a shell hands the program of this line, one to a line of what it prints, or none where it would not run it.
 *
 * @return list<string>
 */
function theWordsAShellMakesOf(string $line): array
{
    try {
        return explode("\n", rtrim(Process::fromShellCommandline($line)->mustRun()->getOutput(), "\n"));
    } catch (ExceptionInterface) {
        return [];
    }
}

it('says the command as the stack\'s terminal prints it, each word a shell takes as it is left bare', function (): void {
    expect(TheCommandLine::of('docker', 'compose', '--project-name', 'media', 'up', '-d')->asTyped())
        ->toBe('docker compose --project-name media up -d');
});

it('says a command of one word as that word', function (): void {
    expect(TheCommandLine::of('true')->asTyped())->toBe('true');
});

it('quotes every word a shell would take apart, so copying the line runs the same words', function (string ...$words): void {
    $line = TheCommandLine::of('printf', '%s\n', ...$words)->asTyped();

    expect(theWordsAShellMakesOf($line))->toBe($words);
})->with([
    'a folder with a space' => ['/srv/my media/compose.yaml'],
    'two spaces in a row' => ['/srv/my  media'],
    'a quote' => ["/srv/anna's media"],
    'a variable, a backtick and a star' => ['$HOME', '`id`', '*'],
    'an end of command and a comment' => ['a;b', '#c', 'a&b'],
    'a backslash' => ['C:\media'],
    'a home folder' => ['~/media'],
    'an empty word between two' => ['a', '', 'b'],
]);

it('keeps a line the stack wrote whole as it is', function (): void {
    expect(TheCommandLine::written("lemonfiber settings set 'media.root=/srv/my media'")->asTyped())->toBe("lemonfiber settings set 'media.root=/srv/my media'");
});
