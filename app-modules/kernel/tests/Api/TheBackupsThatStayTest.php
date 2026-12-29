<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\TheBackupsThatStay;
use Modules\Kernel\Api\UninstallSaysNothing;

it('holds where the backups lie, how many there are, what they occupy, the newest and how to remove them', function (): void {
    $backups = TheBackupsThatStay::at('/srv/backups', 2, 1_024, '/srv/backups/two.tar', 'rm -r /srv/backups');

    expect([$backups->areSaid(), $backups->where(), $backups->archives(), $backups->bytes(), $backups->newest(), $backups->byHand()])
        ->toBe([true, '/srv/backups', 2, 1_024, '/srv/backups/two.tar', 'rm -r /srv/backups'])
        ->and(TheBackupsThatStay::none()->areSaid())->toBeFalse();
});

it('refuses backups with a blank place or way to remove them, or a figure below none', function (string $where, int $archives, int $bytes, string $byHand, string $field): void {
    expect(static fn(): TheBackupsThatStay => TheBackupsThatStay::at($where, $archives, $bytes, '', $byHand))
        ->toThrow(UninstallSaysNothing::class, $field);
})->with([
    'no place' => [' ', 1, 1, 'rm -r /srv/backups', '`at`'],
    'no way to remove them' => ['/srv/backups', 1, 1, ' ', '`by_hand`'],
    'archives below none' => ['/srv/backups', -1, 1, 'rm -r /srv/backups', '`archives`'],
    'a size below none' => ['/srv/backups', 1, -1, 'rm -r /srv/backups', '`bytes`'],
]);
