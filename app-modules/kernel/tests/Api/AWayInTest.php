<?php

declare(strict_types=1);

use Illuminate\Support\Stringable;
use Modules\Kernel\Api\AWayIn;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\MustNotLeaveThisProcess;
use Modules\Kernel\Api\WhetherTypingIsEncrypted;

/** What the link folds to, written out. */
function theLinkOf(AWayIn $wayIn): string
{
    return $wayIn->link(
        by: static fn(string $link, Instant $until, WhetherTypingIsEncrypted $typing): Stringable => str(sprintf('%s until %d, %s', $link, $until->epochSeconds(), $typing->name)),
        none: static fn(): Stringable => str('no link'),
    )->toString();
}

function aWayInByALink(): AWayIn
{
    return AWayIn::by('https://films.example/in/a-made-up-link', Instant::atEpochSeconds(1798725600), WhetherTypingIsEncrypted::Encrypted);
}

it('carries the link, until when it is good, and whether typing there is encrypted', function (): void {
    expect(theLinkOf(aWayInByALink()))->toBe('https://films.example/in/a-made-up-link until 1798725600, Encrypted')
        ->and(aWayInByALink()->code())->toBe('');
});

it('keeps its link where a one-time code is put beside it', function (): void {
    $wayIn = AWayIn::withACode(aWayInByALink(), 'abcdefghij');

    expect($wayIn->code())->toBe('abcde fghij')
        ->and(theLinkOf($wayIn))->toBe(theLinkOf(aWayInByALink()));
});

it('is nothing where nobody is given a way in', function (): void {
    expect(theLinkOf(AWayIn::none()))->toBe('no link')
        ->and(AWayIn::none()->code())->toBe('');
});

it('refuses a blank link and a blank code, naming which', function (Closure $made, string $which): void {
    expect($made)->toThrow(InvitationSaysNothing::class, $which);
})->with([
    'link' => [static fn(): AWayIn => AWayIn::by(' ', Instant::atEpochSeconds(1798725600), WhetherTypingIsEncrypted::InTheClear), '`link`'],
    'code' => [static fn(): AWayIn => AWayIn::withACode(aWayInByALink(), ' '), '`code`'],
]);

it('shows neither the link nor the code when it is dumped or encoded', function (): void {
    $wayIn = AWayIn::withACode(aWayInByALink(), 'abcdefghij');

    foreach ([print_r($wayIn, return: true), (string) json_encode($wayIn)] as $shown) {
        expect($shown)->toContain('hidden')
            ->and($shown)->not->toContain('a-made-up-link')
            ->and($shown)->not->toContain('abcdefghij');
    }
});

it('refuses to be serialised, or read back from what was', function (): void {
    expect(static fn(): string => serialize(aWayInByALink()))->toThrow(MustNotLeaveThisProcess::class)
        ->and(static fn() => aWayInByALink()->__unserialize([]))->toThrow(MustNotLeaveThisProcess::class);
});

it('says a page that is not reached encrypted is in the clear, whatever the stack said of it', function (string $link, WhetherTypingIsEncrypted $said, string $typing): void {
    expect(str_ends_with(theLinkOf(AWayIn::by($link, Instant::atEpochSeconds(1798725600), $said)), $typing))->toBeTrue();
})->with([
    'http said to be encrypted' => ['http://loft.local:5056/in/abc', WhetherTypingIsEncrypted::Encrypted, 'InTheClear'],
    'https said to be encrypted' => ['HTTPS://films.example/in/abc', WhetherTypingIsEncrypted::Encrypted, 'Encrypted'],
    'https said to be in the clear' => ['https://films.example/in/abc', WhetherTypingIsEncrypted::InTheClear, 'InTheClear'],
]);
