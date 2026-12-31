<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function expect;
use function it;

use Modules\Kernel\Api\TheClientsThatDidNotSay;
use Modules\Sdk\Api\InFlightIsUnreadable;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Internal\TheClientsThatDidNotSaySent;

use function sprintf;

/** @param array<mixed> $table */
function theClientsAsRead(array $table): TheClientsThatDidNotSay
{
    return TheClientsThatDidNotSaySent::under($table, WireField::Unread, InFlightIsUnreadable::missing(WireField::Unread));
}

it('reads each client that did not say with why, in the stack\'s order, and a reason it has no word for as one', function (): void {
    $read = [];

    foreach (theClientsAsRead(['unread' => [
        ['service' => 'sabnzbd', 'protocol' => 'usenet', 'because' => 'silent'],
        ['service' => 'qbittorrent', 'protocol' => 'torrent', 'because' => 'refused'],
        ['service' => 'deluge', 'protocol' => 'torrent', 'because' => 'unasked'],
        ['service' => 'newer', 'protocol' => 'usenet', 'because' => 'in-a-newer-way'],
    ]]) as $client) {
        $read[] = sprintf('%s %s', $client->service->named(), $client->why->name);
    }

    expect($read)->toBe(['sabnzbd Silent', 'qbittorrent Refused', 'deluge Unasked', 'newer Something']);
});

it('reads none where the stack left the field out or gave none', function (): void {
    expect(theClientsAsRead([]))->toHaveCount(0)
        ->and(theClientsAsRead(['unread' => null]))->toHaveCount(0)
        ->and(theClientsAsRead(['unread' => []]))->toHaveCount(0);
});

it('refuses a client it cannot read whole', function (mixed $sent): void {
    expect(static fn(): TheClientsThatDidNotSay => theClientsAsRead(['unread' => $sent]))->toThrow(InFlightIsUnreadable::class, 'unread');
})->with([
    'no list' => ['sabnzbd'],
    'a client that is no table' => [['sabnzbd']],
    'no service' => [[['protocol' => 'usenet', 'because' => 'silent']]],
    'no reason' => [[['service' => 'sabnzbd', 'protocol' => 'usenet']]],
]);
