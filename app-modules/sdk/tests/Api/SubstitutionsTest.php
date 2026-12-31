<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function array_map;
use function expect;
use function is_array;
use function it;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\AFill;
use Modules\Kernel\Api\AServiceNotMoved;
use Modules\Sdk\Api\SubstitutionIsUnreadable;
use Modules\Sdk\Api\Substitutions;

use function sprintf;

use Tests\Support\APluginAsItArrives;
use Tests\Support\AStepLeftUnsettled;

/**
 * A `substitution` envelope whose choice has these fields changed.
 *
 * `substitution` is stood in for and not judged: each case spoils one row the contract fixes, to show the reader refuses it by its position, and the payloads a stack does send are judged in `ChoosingAFillerContractTest`.
 *
 * @param array<string, mixed> $choice
 *
 * @return Envelope<mixed>
 */
function aChoiceSaying(array $choice): Envelope
{
    return new Envelope(1, 'substitution', [
        'agreement' => 'a-reading',
        'applied' => false,
        'rehearsed' => false,
        'substitution' => [...['asked_by' => ['seerr'], 'capability' => 'media-server', 'leaves_unfilled' => [], 'leaves_behind' => [], 'along' => [], 'now' => 'plex', 'was' => null], ...$choice],
    ]);
}

it('refuses a row it cannot read by its position, first or later, in every list', function (): void {
    $loss = ['by' => 'tdarr', 'capability' => 'transcoder'];
    $behind = ['capability' => 'media-server', 'kind' => 'accounts', 'said' => 'the accounts the media server holds'];
    $refused = [
        'Row 1 of `asked_by` in the substitution envelope has no readable `service`.' => ['asked_by' => ['seerr', ' ']],
        'Row 2 of `asked_by` in the substitution envelope' => ['asked_by' => ['seerr', 'bazarr', 3]],
        'Row 1 of `leaves_unfilled` in the substitution envelope has no readable `by`.' => ['leaves_unfilled' => [$loss, 'tdarr']],
        'Row 2 of `leaves_unfilled` in the substitution envelope has no readable `capability`.' => ['leaves_unfilled' => [$loss, $loss, [...$loss, 'capability' => ' ']]],
        'Row 1 of `leaves_behind` in the substitution envelope has no readable `said`.' => ['leaves_behind' => [$behind, 'accounts']],
        'Row 1 of `leaves_behind` in the substitution envelope has no readable `capability`.' => ['leaves_behind' => [$behind, [...$behind, 'capability' => '']]],
        'Row 0 of `leaves_behind` in the substitution envelope has no readable `said`.' => ['leaves_behind' => [[...$behind, 'said' => ' ']]],
        'The substitution envelope has no readable `leaves_behind`' => ['leaves_behind' => null],
        'The substitution envelope has no readable `along`' => ['along' => null],
        'Row 0 of `along` in the substitution envelope has no readable `capability`.' => ['along' => ['identity-source']],
        'Row 1 of `along` in the substitution envelope has no readable `called`.' => ['along' => [['capability' => 'identity-source', 'called' => 'Plex'], ['capability' => 'identity-source', 'called' => ' ']]],
        'Row 0 of `along` in the substitution envelope has no readable `was`.' => ['along' => [['capability' => 'identity-source', 'called' => 'Plex', 'was' => 3]]],
    ];

    foreach ($refused as $message => $choice) {
        expect(static fn(): AFill => Substitutions::fillIn(aChoiceSaying($choice)))->toThrow(SubstitutionIsUnreadable::class, $message, $message);
    }
});

it('reads what stays behind with the part a choice stops, in the stack\'s order and words', function (): void {
    $fill = Substitutions::fillIn(aChoiceSaying(['leaves_behind' => [
        ['capability' => 'media-server', 'kind' => 'accounts', 'said' => 'the accounts Jellyfin holds'],
        ['capability' => 'media-server', 'kind' => 'watched', 'said' => ' what each member watched '],
    ]]));
    $read = [];

    foreach ($fill->behind() as $left) {
        $read[] = sprintf('%s|%s', $left->capability()->named(), $left->said());
    }

    expect($read)->toBe(['media-server|the accounts Jellyfin holds', 'media-server|what each member watched'])
        ->and(Substitutions::fillIn(aChoiceSaying([]))->behind()->count())->toBe(0);
});

it('reads each guard a choice moved, beside the choice', function (): void {
    $envelope = aChoiceSaying([]);
    $data = $envelope->data;
    $data = is_array($data) ? $data : [];
    $moved = new Envelope(1, 'substitution', [...$data, 'guards' => [['service' => 'decline', 'plugin' => 'plugin-decline', 'taken' => true]]]);

    expect(Substitutions::fillIn($moved)->followed()->guards())->toHaveCount(1)
        ->and(Substitutions::fillIn($envelope)->followed()->guards())->toHaveCount(0);
});

it('reads each grant to a plugin a choice ended, with what the plugin may still hold, and none where it says nothing of it', function (): void {
    $envelope = aChoiceSaying([]);
    $data = $envelope->data;
    $data = is_array($data) ? $data : [];
    $ending = Substitutions::fillIn(new Envelope(1, 'substitution', [...$data, 'ended' => APluginAsItArrives::theGrantsEndedOnTheWire()]));
    $read = [];

    foreach ($ending->ended() as $end) {
        $read[] = sprintf('%s:%s %s %s', $end->grant()->plugin()->named(), $end->grant()->credential(), $end->leaves()->mayStillHold() ? 'held' : 'not held', $end->leaves()->rotate());
    }

    expect($read)->toBe([sprintf('tdarr:jellyfin.key held %s', APluginAsItArrives::ROTATE)])
        ->and(Substitutions::fillIn($envelope)->ended())->toHaveCount(0)
        ->and(static fn(): AFill => Substitutions::fillIn(new Envelope(1, 'substitution', [...$data, 'ended' => [['grant' => 'jellyfin.key']]])))
        ->toThrow(SubstitutionIsUnreadable::class, '`ended`');
});

it('reads each step after a choice that did not come through', function (): void {
    $data = aChoiceSaying([])->data;
    $data = is_array($data) ? $data : [];
    $answer = static fn(mixed $sent): AFill => Substitutions::fillIn(new Envelope(1, 'substitution', [...$data, 'unsettled' => $sent]));

    expect($answer(AStepLeftUnsettled::onTheWire())->followed()->unsettled())->toEqual(AStepLeftUnsettled::steps())
        ->and(static fn(): AFill => $answer('the routes'))->toThrow(SubstitutionIsUnreadable::class, '`unsettled`');
});

it('reads each service a choice did not move and why, and refuses one it cannot read', function (): void {
    $data = aChoiceSaying([])->data;
    $data = is_array($data) ? $data : [];
    $answer = static fn(mixed $sent): array => array_map(
        static fn(AServiceNotMoved $service): array => [$service->service()->named(), $service->why()],
        [...Substitutions::fillIn(new Envelope(1, 'substitution', [...$data, 'unran' => $sent]))->followed()->notMoved()],
    );

    expect($answer([['service' => 'emby', 'because' => 'it never became healthy']]))->toBe([['emby', 'it never became healthy']])
        ->and($answer(null))->toBe([]);

    foreach (['emby', ['emby'], [['service' => 'emby']], [['because' => 'it never became healthy']]] as $unreadable) {
        expect(static fn(): array => $answer($unreadable))->toThrow(SubstitutionIsUnreadable::class, '`unran`');
    }
});

it('reads each capability a choice takes along, with what fills it now where one does', function (): void {
    $read = [];

    foreach (Substitutions::fillIn(aChoiceSaying(['along' => [
        ['capability' => 'identity-source', 'called' => 'Plex', 'was' => 'Jellyfin'],
        ['capability' => 'media-info', 'called' => 'Plex', 'was' => null],
        ['capability' => 'transcoder', 'called' => 'Plex'],
    ]]))->along() as $one) {
        $read[] = sprintf('%s|%s|%s', $one->capability()->named(), $one->called(), $one->was());
    }

    expect($read)->toBe(['identity-source|Plex|Jellyfin', 'media-info|Plex|', 'transcoder|Plex|']);
});
