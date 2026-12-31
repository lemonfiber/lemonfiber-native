<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Generated\ClosedWords;
use Modules\Kernel\Api\HowALockStands;
use Modules\Kernel\Api\HowAServiceFell;
use Modules\Kernel\Api\HowASignOutWent;
use Modules\Kernel\Api\HowSomebodyGetsIn;
use Modules\Kernel\Api\WhereAPasswordWasChosen;
use Modules\Kernel\Api\WhereASessionStands;
use Modules\Kernel\Api\WhyAClientDidNotSay;
use Tests\Support\TheWireUnions;

it('has a case for every word the contract closes a set of, and none besides', function (array $cases, string $type): void {
    /** @var list<BackedEnum> $cases */
    $words = ClosedWords::LISTED[$type] ?? [];
    sort($words);

    expect($words)->not->toBe([], $type)
        ->and(TheWireUnions::valuesOf($cases))->toBe($words, $type);
})->with([
    'LockedHow' => [HowALockStands::cases(), 'LockedHow'],
    'SignedOutHow' => [HowASignOutWent::cases(), 'SignedOutHow'],
    'WayIn' => [HowSomebodyGetsIn::cases(), 'WayIn'],
    'ChosenAt' => [WhereAPasswordWasChosen::cases(), 'ChosenAt'],
    'SignedOutOf' => [WhereASessionStands::cases(), 'SignedOutOf'],
    'UnreadBecause' => [WhyAClientDidNotSay::cases(), 'UnreadBecause'],
    'Fell' => [HowAServiceFell::cases(), 'Fell'],
]);
