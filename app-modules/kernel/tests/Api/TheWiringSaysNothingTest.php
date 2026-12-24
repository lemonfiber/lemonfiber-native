<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\TheWiringSaysNothing;
use Modules\Kernel\Api\WhereAConnectionStands;

it('names a connection state built wrongly by its word, and one this app has no word for by the shared word', function (): void {
    expect(TheWiringSaysNothing::wrongly(WhereAConnectionStands::Failed)->getMessage())->toContain('`failed`')
        ->and(TheWiringSaysNothing::wrongly(WhereAConnectionStands::Something)->getMessage())->toContain('`something`');
});
