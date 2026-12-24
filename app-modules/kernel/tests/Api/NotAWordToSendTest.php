<?php

declare(strict_types=1);

use Modules\Kernel\Api\NotAWordToSend;

it('names what the word would have said, and that nothing is asked in a word this app cannot name', function (): void {
    $refused = NotAWordToSend::for('scope');

    expect($refused)->toBeInstanceOf(InvalidArgumentException::class)
        ->and($refused->getMessage())->toBe('A scope this app has no word for was about to be asked for, and nothing is asked in a word this app cannot name.');
});
