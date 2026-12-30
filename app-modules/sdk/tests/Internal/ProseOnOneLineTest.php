<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function expect;
use function it;

use Modules\Sdk\Internal\ProseOnOneLine;

it('folds the spaces and line ends of a title, a series and a description, however deep', function (): void {
    $sent = ['title' => ['title' => " The\nLong  Way ", 'overview' => "One.\r\n\r\nTwo.", 'seasons' => [['episodes' => [['title' => "Part\tone", 'series' => "A\nB"]]]]], 'description' => "What  it\nis"];

    expect(ProseOnOneLine::in('held', $sent))->toBe(['title' => ['title' => 'The Long Way', 'overview' => 'One. Two.', 'seasons' => [['episodes' => [['title' => 'Part one', 'series' => 'A B']]]]], 'description' => 'What it is']);
});

it('folds a name only where it names a channel or somebody, and leaves every other as it was sent', function (string $kind, string $read): void {
    expect(ProseOnOneLine::in($kind, ['name' => "BBC\nOne"]))->toBe(['name' => $read]);
})->with([
    'channels' => ['channels', 'BBC One'],
    'the guide' => ['guide', 'BBC One'],
    'a title' => ['title', 'BBC One'],
    'settings' => ['settings', "BBC\nOne"],
]);

it('leaves a path, a command and a line of a log as they were sent, and a payload that is no table', function (): void {
    $sent = ['path' => '/srv/my  media', 'command' => ['ls', '/srv/my  media'], 'line' => "a  b\nc", 'count' => 3];

    expect(ProseOnOneLine::in('logs', $sent))->toBe($sent)
        ->and(ProseOnOneLine::in('logs', null))->toBeNull();
});
