<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function expect;
use function it;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\Ability;
use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\Capabilities;
use Modules\Kernel\Api\EnvelopeIsNotRead;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\WhetherItIsOffered;
use Modules\Sdk\Api\Abilities;
use Modules\Sdk\Api\CapabilitiesAreUnreadable;

use function sprintf;
use function str_repeat;

use Tests\Support\WhatTheContractAccepts;

/** The stack whose declaration is read. */
function theStackThatDeclares(): StackId
{
    return StackId::of(Nonce::of(str_repeat('d', Nonce::SHORTEST)));
}

/**
 * A `capabilities` envelope holding whatever the case under test is about.
 *
 * Built by hand rather than fetched, for {@see aRepertoireSaying()}'s reason:
 * what is tested includes what the wire says when the contract does not allow
 * it.
 *
 * @return Envelope<mixed>
 */
function aDeclarationSaying(mixed $data): Envelope
{
    return new Envelope(1, 'capabilities', $data);
}

/** What the declaration came to, for one path. */
function whatItSaysOf(Capabilities $declared, string $path): WhetherItIsOffered
{
    return $declared->whetherItOffers(Ability::of($path));
}

it('reads each path the stack declares as what the stack says of it', function (): void {
    $declared = Abilities::in(aDeclarationSaying(['capabilities' => [
        '/api/status' => 'available',
        '/api/actions/backup' => 'unconfigured',
        '/api/actions/invite' => 'unpermitted',
    ]]), theStackThatDeclares());

    expect(whatItSaysOf($declared, '/api/status'))->toBe(WhetherItIsOffered::Offered)
        ->and(whatItSaysOf($declared, '/api/actions/backup'))->toBe(WhetherItIsOffered::NotSetUp)
        ->and(whatItSaysOf($declared, '/api/actions/invite'))->toBe(WhetherItIsOffered::NotTheirs)
        ->and(whatItSaysOf($declared, '/api/actions/restart'))->toBe(WhetherItIsOffered::NeedsANewerLemonfiber)
        ->and($declared->describes(theStackThatDeclares()))->toBeTrue();
});

it('carries a path this app has never heard of rather than refusing the answer for it', function (): void {
    // A stack newer than this app declares requests nothing here asks for.
    $declared = Abilities::in(aDeclarationSaying(['capabilities' => [
        '/api/something-not-yet-written' => 'available',
        '/api/status' => 'available',
    ]]), theStackThatDeclares());

    expect(whatItSaysOf($declared, '/api/status'))->toBe(WhetherItIsOffered::Offered);
});

it('reads a stack that declares nothing as one that has none of it', function (): void {
    $declared = Abilities::in(aDeclarationSaying(['capabilities' => []]), theStackThatDeclares());

    expect(whatItSaysOf($declared, '/api/status'))->toBe(WhetherItIsOffered::NeedsANewerLemonfiber);
});

it('reads a state this app has no word for as one, offering the act it is about as one the app must be updated for, beside the rest', function (): void {
    $declared = Abilities::in(aDeclarationSaying(['capabilities' => ['/api/status' => 'maybe', '/api/actions/backup' => 'available']]), theStackThatDeclares());

    expect(whatItSaysOf($declared, '/api/status'))->toBe(WhetherItIsOffered::NeedsANewerApp)
        ->and(whatItSaysOf($declared, '/api/actions/backup'))->toBe(WhetherItIsOffered::Offered);
});

it('refuses a state that is not a word at all', function (): void {
    expect(fn(): Capabilities => Abilities::in(aDeclarationSaying(['capabilities' => ['/api/status' => true]]), theStackThatDeclares()))
        ->toThrow(CapabilitiesAreUnreadable::class, '/api/status is in a state that is not a word');
});

it('refuses a declaration with no list of what it serves', function (mixed $data): void {
    expect(fn(): Capabilities => Abilities::in(aDeclarationSaying($data), theStackThatDeclares()))
        ->toThrow(CapabilitiesAreUnreadable::class, 'has no `capabilities`');
})->with([
    'no payload' => [null],
    'no list' => [[]],
    'not a list' => [['capabilities' => 'everything']],
]);

it('refuses an answer in a wire version this app does not read', function (): void {
    expect(fn(): Capabilities => Abilities::in(new Envelope(99, 'capabilities', ['capabilities' => []]), theStackThatDeclares()))
        ->toThrow(EnvelopeIsNotRead::class);
});

it('stands in for a stack with a payload the contract would accept', function (): void {
    $payload = ['api_version' => 1, 'kind' => 'capabilities', 'data' => ['scope' => 'operator', 'capabilities' => [
        '/api/status' => 'available',
        '/api/actions/backup' => 'unconfigured',
        '/api/actions/invite' => 'unpermitted',
    ]]];

    expect(WhatTheContractAccepts::complaintsAbout('CapabilitiesEnvelope', $payload))->toBe(
        [],
        "The payload this suite stands in for a stack with is not one a stack would send.\n",
    );
});

/**
 * A member's act the stack says is not working, as `stalled` carries it.
 *
 * @return array<string, mixed>
 */
function anActStalled(string $act): array
{
    return ['act' => $act, 'obstacle' => [
        'code' => 'STACK-20',
        'said' => "This isn't working right now, and whoever runs the house has been told.",
        'remedy' => 'Try again a little later.',
    ]];
}

it('reads each act the stack says is not working with the words it wrote for the household, and none where it names none', function (): void {
    $stalled = Abilities::in(aDeclarationSaying(['capabilities' => [], 'stalled' => [anActStalled('play'), anActStalled('sign-in')]]), theStackThatDeclares())->actsNotWorking();
    $told = $stalled->whatIsSaidOf(AMembersAct::SignIn);

    expect($stalled->count())->toBe(2)
        ->and([$told->sentence(), $told->remedy()])->toBe(["This isn't working right now, and whoever runs the house has been told.", 'Try again a little later.'])
        ->and($stalled->whatIsSaidOf(AMembersAct::Ask)->wasSaid())->toBeFalse()
        ->and(Abilities::in(aDeclarationSaying(['capabilities' => []]), theStackThatDeclares())->actsNotWorking()->count())->toBe(0)
        ->and(Abilities::in(aDeclarationSaying(['capabilities' => [], 'stalled' => null]), theStackThatDeclares())->actsNotWorking()->count())->toBe(0);
});

it('refuses an act not working that it cannot read, by what it cannot read', function (mixed $stalled, string $field): void {
    expect(fn(): Capabilities => Abilities::in(aDeclarationSaying(['capabilities' => [], 'stalled' => $stalled]), theStackThatDeclares()))
        ->toThrow(CapabilitiesAreUnreadable::class, sprintf('has no `%s`', $field));
})->with([
    'not a list' => ['play', 'stalled'],
    'a row that is not a table' => [['play'], 'stalled'],
    'no act' => [[['obstacle' => anActStalled('play')['obstacle']]], 'stalled'],
    'no obstacle' => [[['act' => 'play']], 'obstacle'],
    'no sentence' => [[['act' => 'play', 'obstacle' => ['code' => 'STACK-20', 'remedy' => 'Try again a little later.']]], 'said'],
    'no remedy' => [[['act' => 'play', 'obstacle' => ['code' => 'STACK-20', 'said' => 'It is not working.']]], 'remedy'],
]);

it('reads an act not working that this app has no word for as one, with what the stack said of it', function (): void {
    $stalled = Abilities::in(aDeclarationSaying(['capabilities' => [], 'stalled' => [anActStalled('download'), anActStalled('play')]]), theStackThatDeclares())->actsNotWorking();
    $told = $stalled->whatIsSaidOf(AMembersAct::Something);

    expect($stalled->count())->toBe(2)
        ->and([$told->sentence(), $told->remedy()])->toBe(["This isn't working right now, and whoever runs the house has been told.", 'Try again a little later.'])
        ->and($stalled->whatIsSaidOf(AMembersAct::Play)->wasSaid())->toBeTrue();
});

it('stands in for a stack naming an act not working with a payload the contract would accept', function (): void {
    $payload = ['api_version' => 1, 'kind' => 'capabilities', 'data' => ['scope' => 'member', 'capabilities' => ['/api/play' => 'available'], 'stalled' => [anActStalled('live-tv')]]];

    expect(WhatTheContractAccepts::complaintsAbout('CapabilitiesEnvelope', $payload))->toBe([]);
});
