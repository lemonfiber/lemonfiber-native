<?php

declare(strict_types=1);

namespace Modules\Connection\Tests\Api;

use function expect;
use function it;

use Modules\Connection\Api\SayingTheAppIsInUse;
use Modules\Connection\Api\WhetherItWasSaid;
use Modules\Kernel\Api\AGrant;
use Modules\Kernel\Api\HowSayingItIsInUseWent;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Noted;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\SealedPayload;
use Modules\Kernel\Api\SecondsIn;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Shape;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheGrantIsFor;
use Modules\Kernel\Api\ThisDevice;
use Modules\Kernel\Api\Unsealed;
use Modules\Kernel\Api\Whose;

use function sprintf;
use function str_repeat;

use Tests\Support\AnAppSayingItIsInUse;
use Tests\Support\APhoneHoldingTwoStacks;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\ACaptureInMemory;
use Tests\Support\Fakes\AHouseThatHearsItIsInUse;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\ASealInMemory;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\GrantsKeptInMemory;
use Tests\Support\Fakes\InUseKeptInMemory;
use Tests\Support\TheGrantAsSeen;

/** The moment these tests start at. */
const IN_USE_FROM = AroundThePhone::NOW;

/** The house these tests are in. */
function theHouseInUse(string $seed = 'a'): Stack
{
    return APhoneHoldingTwoStacks::aStack($seed);
}

/** A keychain holding this person's session on the house. */
function aKeychainFor(Whose $whose, string $seed = 'a'): AKeychainInMemory
{
    $keychain = AKeychainInMemory::working();
    $keychain->keep(theHouseInUse($seed)->id(), Session::of(sprintf('%s-session', $whose->forTheStore())), $whose);

    return $keychain;
}

/** A house renewing every grant until this moment. */
function aHouseRenewingUntil(int $until): AHouseThatHearsItIsInUse
{
    return AHouseThatHearsItIsInUse::answering(HowSayingItIsInUseWent::renewed(Instant::atEpochSeconds($until)));
}

/** A phone in front of somebody since this moment. */
function inFrontSince(int $arrived): ACaptureInMemory
{
    $capture = ACaptureInMemory::away();
    $capture->cameBackAt(Instant::atEpochSeconds($arrived));

    return $capture;
}

it('says it on the first look after the app came in front, and not again on the next look', function (): void {
    $house = aHouseRenewingUntil(IN_USE_FROM + 100);
    $saying = AnAppSayingItIsInUse::over(capture: inFrontSince(IN_USE_FROM - 5), storage: aKeychainFor(Whose::member('ada')), house: $house);

    expect($saying->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::Said)
        ->and($saying->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::NotDue)
        ->and($house->heardFrom())->toBe(['ada-session']);
});

it('says it again once the app comes back in front, and not where it came back no later than it was said', function (): void {
    $house = aHouseRenewingUntil(IN_USE_FROM + 100);
    $capture = inFrontSince(IN_USE_FROM - 5);
    $kept = InUseKeptInMemory::empty();
    $clock = FrozenClock::at(Instant::atEpochSeconds(IN_USE_FROM));
    $seal = ASealInMemory::working();
    $over = static fn(): SayingTheAppIsInUse => AnAppSayingItIsInUse::over(capture: $capture, storage: aKeychainFor(Whose::member('ada')), house: $house, seal: $seal, kept: $kept, clock: $clock);

    $over()->lookedAt(theHouseInUse());
    $capture->backgrounded();
    $capture->cameBackAt(Instant::atEpochSeconds(IN_USE_FROM));
    $sameMoment = $over()->lookedAt(theHouseInUse());
    $capture->cameBackAt(Instant::atEpochSeconds(IN_USE_FROM + 1));
    $clock->moveTo(Instant::atEpochSeconds(IN_USE_FROM + 2));

    expect($sameMoment)->toBe(WhetherItWasSaid::NotDue)
        ->and($over()->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::Said)
        ->and($house->heardFrom())->toBe(['ada-session', 'ada-session']);
});

it('says it again a day after it was said while the app stays in front, and not a second sooner', function (): void {
    $house = aHouseRenewingUntil(IN_USE_FROM + 100);
    $clock = FrozenClock::at(Instant::atEpochSeconds(IN_USE_FROM));
    $saying = AnAppSayingItIsInUse::over(capture: inFrontSince(IN_USE_FROM - 5), storage: aKeychainFor(Whose::member('ada')), house: $house, clock: $clock);

    $saying->lookedAt(theHouseInUse());
    $clock->moveTo(Instant::atEpochSeconds(IN_USE_FROM + SecondsIn::ADay->value - 1));
    $early = $saying->lookedAt(theHouseInUse());
    $clock->moveTo(Instant::atEpochSeconds(IN_USE_FROM + SecondsIn::ADay->value));

    expect($early)->toBe(WhetherItWasSaid::NotDue)
        ->and($saying->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::Said)
        ->and($house->heardFrom())->toHaveCount(2);
});

it('says it for another member signing in on the same house, even right after it was said for the first', function (): void {
    $house = aHouseRenewingUntil(IN_USE_FROM + 100);
    $kept = InUseKeptInMemory::empty();
    $capture = inFrontSince(IN_USE_FROM - 5);
    $seal = ASealInMemory::working();
    $keychain = aKeychainFor(Whose::member('ada'));
    $saying = AnAppSayingItIsInUse::over(capture: $capture, storage: $keychain, house: $house, seal: $seal, kept: $kept);

    $saying->lookedAt(theHouseInUse());
    $keychain->keep(theHouseInUse()->id(), Session::of('robin-session'), Whose::member('robin'));

    expect($saying->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::Said)
        ->and($saying->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::NotDue)
        ->and($house->heardFrom())->toBe(['ada-session', 'robin-session']);
});

it('says nothing for the operator, with no session, or while nobody is looking', function (): void {
    $house = aHouseRenewingUntil(IN_USE_FROM + 100);

    expect(AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::theOperator()), house: $house)->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::NothingToSay)
        ->and(AnAppSayingItIsInUse::over(storage: AKeychainInMemory::working(), house: $house)->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::NothingToSay)
        ->and(AnAppSayingItIsInUse::over(capture: ACaptureInMemory::away(), storage: aKeychainFor(Whose::member('ada')), house: $house)->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::NothingToSay)
        ->and($house->heardFrom())->toBe([]);
});

it('lets the grant kept here stand as long as the house renewed it to, and keeps none where none was kept', function (): void {
    $grants = GrantsKeptInMemory::working();
    $for = TheGrantIsFor::of(Whose::member('ada'), ThisDevice::named(AnAppSayingItIsInUse::THIS_DEVICE));
    $grants->keepTheGrant(theHouseInUse()->id(), $for, AGrant::of(str_repeat('7', 32), Instant::atEpochSeconds(IN_USE_FROM + 10)));
    $saying = AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::member('ada')), house: aHouseRenewingUntil(IN_USE_FROM + 500), grants: $grants);

    $saying->lookedAt(theHouseInUse());

    expect(TheGrantAsSeen::of($grants->theGrantOn(theHouseInUse()->id(), $for)))->toBe(sprintf('%s until %d', str_repeat('7', 32), IN_USE_FROM + 500));

    $none = GrantsKeptInMemory::working();
    AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::member('ada')), grants: $none)->lookedAt(theHouseInUse());

    expect(TheGrantAsSeen::of($none->theGrantOn(theHouseInUse()->id(), $for)))->toBe(TheGrantAsSeen::NONE);
});

it('notes it was said where the house renewed nothing, so it asks again at the next arrival and not on every look', function (): void {
    $house = AHouseThatHearsItIsInUse::answering(HowSayingItIsInUseWent::refused(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));
    $saying = AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::member('ada')), house: $house);

    expect($saying->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::Refused)
        ->and($saying->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::NotDue)
        ->and($house->heardFrom())->toHaveCount(1);
});

it('lets go of a session the house refused, and keeps one the house only failed to hear', function (KindOfObstacle $kind, bool $kept): void {
    $keychain = aKeychainFor(Whose::member('ada'));
    AnAppSayingItIsInUse::over(storage: $keychain, house: AHouseThatHearsItIsInUse::answering(HowSayingItIsInUseWent::refused(Obstacle::of($kind))))->lookedAt(theHouseInUse());

    expect($keychain->isHolding(theHouseInUse()->id()))->toBe($kept);
})->with([
    'refused' => [KindOfObstacle::CredentialWasRefused, false],
    'not heard' => [KindOfObstacle::StackDidNotAnswer, true],
]);

it('says it again where the seal would not keep that it was said, or what was kept will not open or read', function (): void {
    $house = aHouseRenewingUntil(IN_USE_FROM + 100);
    $unsealed = AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::member('ada')), house: $house, seal: ASealInMemory::withNoSecureStorage());
    $unsealed->lookedAt(theHouseInUse());

    $kept = InUseKeptInMemory::empty();
    AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::member('ada')), house: $house, kept: $kept)->lookedAt(theHouseInUse());
    $unopened = AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::member('ada')), house: $house, kept: $kept);

    $unread = InUseKeptInMemory::empty();
    $seal = ASealInMemory::working();
    $seal->seal(Unsealed::of('not a saying'))->either(
        sealed: static fn(SealedPayload $payload): Noted => $unread->keep($seal->stack(theHouseInUse()->id()), $payload, Shape::One, Instant::atEpochSeconds(IN_USE_FROM)),
        refused: static fn(): Noted => Noted::notKept(),
    );

    expect($unsealed->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::Said)
        ->and($unopened->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::Said)
        ->and(AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::member('ada')), house: $house, seal: $seal, kept: $unread)->lookedAt(theHouseInUse()))->toBe(WhetherItWasSaid::Said);
});

it('forgets a house it is asked to, and says whether it keeps anything of one', function (): void {
    $kept = InUseKeptInMemory::empty();
    $saying = AnAppSayingItIsInUse::over(storage: aKeychainFor(Whose::member('ada')), kept: $kept);
    $saying->lookedAt(theHouseInUse());

    expect($saying->keepsAnythingOf(theHouseInUse()->id()))->toBeTrue()
        ->and($saying->keepsAnythingOf(theHouseInUse('b')->id()))->toBeFalse()
        ->and($saying->forgetTheStack(theHouseInUse()->id())->howMany())->toBe(1)
        ->and($saying->keepsAnythingOf(theHouseInUse()->id()))->toBeFalse()
        ->and(AnAppSayingItIsInUse::over(seal: ASealInMemory::withNoSecureStorage(), kept: $kept)->keepsAnythingOf(theHouseInUse()->id()))->toBeTrue();
});
