<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function count;
use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AMember;
use Modules\Kernel\Api\AnObstacleNamed;
use Modules\Kernel\Api\Code;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\Sentence;
use Modules\Kernel\Api\Sentences;
use Modules\Kernel\Api\TheMembers;
use Modules\Kernel\Api\TheObstaclesNamed;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatWasFoundOfTheMembers;
use Modules\Kernel\Api\WhereAMemberStands;

use function sprintf;

use Tests\Support\TheWordCarriedOut;

it('keeps a member by name, joined or still invited', function (): void {
    $anna = AMember::joined('anna');
    $bob = AMember::stillInvited('bob');

    expect([$anna->name(), $anna->hasJoined(), $bob->name(), $bob->hasJoined()])->toBe(['anna', true, 'bob', false])
        ->and(fn(): AMember => AMember::joined(' '))->toThrow(InvitationSaysNothing::class, 'its `name` blank')
        ->and(fn(): AMember => AMember::stillInvited(''))->toThrow(InvitationSaysNothing::class, 'its `name` blank');
});

it('holds members in the stack\'s order', function (): void {
    $anna = AMember::joined('anna');
    $bob = AMember::stillInvited('bob');
    $members = TheMembers::of(...['b' => $anna, 'a' => $bob]);

    expect(iterator_to_array($members, preserve_keys: true))->toBe([$anna, $bob])
        ->and($members)->toHaveCount(2)
        ->and(TheMembers::of())->toHaveCount(0);
});

it('never says somebody is in the household whose account nobody has claimed', function (WhereAMemberStands $stands, string $claimed, string $unclaimed): void {
    expect(AMember::joined('anna', $stands)->saidOnTheScreen())->toBe($claimed)
        ->and(AMember::stillInvited('anna', $stands)->saidOnTheScreen())->toBe($unclaimed);
})->with([
    'working' => [WhereAMemberStands::Active, 'stacks.invitation.member.active', 'stacks.invitation.member.unclaimed'],
    'switched off' => [WhereAMemberStands::Suspended, 'stacks.invitation.member.suspended', 'stacks.invitation.member.unclaimed_and_off'],
    'invited' => [WhereAMemberStands::Invited, 'stacks.invitation.member.invited', 'stacks.invitation.member.invited'],
    'lapsed' => [WhereAMemberStands::Lapsed, 'stacks.invitation.member.expired', 'stacks.invitation.member.expired'],
    'declined' => [WhereAMemberStands::Declined, 'stacks.invitation.member.declined', 'stacks.invitation.member.declined'],
    'a word this app has no word for' => [WhereAMemberStands::Something, TheWordsForSomethingElse::SAID, TheWordsForSomethingElse::SAID],
]);

it('holds what the stack remarks beside the members, and nothing where it was given nothing', function (): void {
    $plain = TheMembers::of(AMember::joined('anna'));
    $remarks = Sentences::of(Sentence::of('Nobody has claimed bob\'s account.'));
    $inTheWay = TheObstaclesNamed::of(AnObstacleNamed::of(Code::of('HOUSE-1'), Sentence::of('The requests could not be read.'), Remedy::of('Start the request service')));
    $remarked = $plain->remarkedOn($remarks, $inTheWay);

    expect($remarked->remarks())->toBe($remarks)
        ->and($remarked->whatStoodInTheWay())->toBe($inTheWay)
        ->and(iterator_to_array($remarked, preserve_keys: false))->toBe(iterator_to_array($plain, preserve_keys: false))
        ->and(iterator_to_array($plain->remarks(), preserve_keys: false))->toBe([])
        ->and(iterator_to_array($plain->whatStoodInTheWay(), preserve_keys: false))->toBe([]);
});

it('takes the arm it was made on', function (): void {
    $members = TheMembers::of(AMember::joined('anna'));
    $found = WhatWasFoundOfTheMembers::found($members)->either(
        found: static fn(TheMembers $held): TheWordCarriedOut => new TheWordCarriedOut($held === $members ? 'found' : 'other'),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;
    $met = WhatWasFoundOfTheMembers::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))->either(
        found: static fn(TheMembers $held): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%d found', count($held))),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
    )->said;

    expect([$found, $met])->toBe(['found', KindOfObstacle::StackDidNotAnswer->value]);
});
