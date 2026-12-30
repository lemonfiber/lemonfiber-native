<?php

declare(strict_types=1);

use Modules\Kernel\Api\HowBig;

it('says a size as the terminal says the same count', function (int $bytes, string $terminal): void {
    $big = HowBig::of($bytes);

    expect(__($big->said, $big->filling, 'en'))->toBe($terminal);
})->with([
    'nothing' => [0, '0 B'],
    'less than a kibibyte' => [512, '512 B'],
    'one short of a kibibyte' => [1_023, '1023 B'],
    'a kibibyte' => [1_024, '1.0 KiB'],
    'a part of one' => [1_536, '1.5 KiB'],
    'rounded up to the band above and said in its own' => [1_048_575, '1024.0 KiB'],
    'mebibytes' => [3_145_728, '3.0 MiB'],
    'one short of two gibibytes' => [2_147_483_647, '2.0 GiB'],
    'rounded down to the nearest tenth' => [1_650_458_624, '1.5 GiB'],
    'rounded up to the nearest tenth' => [1_664_299_828, '1.6 GiB'],
    'ten and a half gibibytes' => [11_274_289_152, '10.5 GiB'],
    'tebibytes' => [2_199_023_255_552, '2.0 TiB'],
]);

it('writes the sign between whole and tenths as the language does', function (): void {
    $big = HowBig::of(1_536);

    expect(__($big->said, $big->filling, 'nl'))->toBe('1,5 KiB');
});
