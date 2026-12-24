<?php

declare(strict_types=1);

use Lemonfiber\Sdk\UnrecognisedWord;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Sdk\Internal\WhyItEnded;

it('reads each reason the stack gives as its own case', function (string $said, WhyTheWorkEnded $read): void {
    expect(WhyItEnded::of($said))->toBe($read);
})->with([
    'released' => ['released', WhyTheWorkEnded::Released],
    'let go' => ['let-go', WhyTheWorkEnded::LetGo],
    'quiet' => ['quiet', WhyTheWorkEnded::Quiet],
]);

it('reads a reason the client was not generated with as something this app has no word for', function (): void {
    expect(WhyItEnded::of(new UnrecognisedWord('from-a-newer-stack')))->toBe(WhyTheWorkEnded::Something);
});

it('reads a reason the client knows and this app does not as something this app has no word for', function (): void {
    expect(WhyItEnded::of('from-a-newer-stack'))->toBe(WhyTheWorkEnded::Something);
});
