<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\HowBig;
use Modules\Kernel\Api\SizeUnit;

it('says a size in the largest unit it fills, to the nearest tenth, and bytes whole', function (int $bytes, SizeUnit $unit, array $filling): void {
    $big = HowBig::of($bytes);

    expect($big->said)->toBe($unit->saidOnTheScreen())
        ->and($big->filling)->toBe($filling);
})->with([
    'nothing' => [0, SizeUnit::Bytes, ['whole' => 0]],
    'one short of a kibibyte' => [1_023, SizeUnit::Bytes, ['whole' => 1_023]],
    'a kibibyte' => [1_024, SizeUnit::Kibibytes, ['whole' => 1, 'tenths' => 0]],
    'rounded into the band above and said in its own' => [1_048_575, SizeUnit::Kibibytes, ['whole' => 1_024, 'tenths' => 0]],
    'a tenth rounded down' => [1_650_458_624, SizeUnit::Gibibytes, ['whole' => 1, 'tenths' => 5]],
    'a tenth rounded up' => [1_664_299_828, SizeUnit::Gibibytes, ['whole' => 1, 'tenths' => 6]],
    'past a thousand of the largest' => [1_319_413_953_331_200, SizeUnit::Tebibytes, ['whole' => 1_200, 'tenths' => 0]],
]);
