<?php

declare(strict_types=1);

use Modules\Kernel\Api\WhatItIsFor;

it('keeps what the stack wrote, the spaces around it left off, markup and addresses untouched', function (): void {
    expect(WhatItIsFor::said(" The name <b>this</b> stack answers at, as in https://home.arpa.\n")->shown())
        ->toBe('The name <b>this</b> stack answers at, as in https://home.arpa.');
});

it('says nothing where the stack says nothing, or only spaces', function (): void {
    expect([WhatItIsFor::nothing()->shown(), WhatItIsFor::said("  \n")->shown()])->toBe(['', '']);
});
