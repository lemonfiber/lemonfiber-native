<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\OnOneLine;

it('folds each run of spaces, tabs and line ends to one space, and leaves none at either end', function (): void {
    expect(OnOneLine::of(" The\r\n\r\nLong \t Way\n")->text)->toBe('The Long Way')
        ->and(OnOneLine::of('The Long Way')->text)->toBe('The Long Way')
        ->and(OnOneLine::of("Qui\u{00A0}?")->text)->toBe("Qui\u{00A0}?");
});
