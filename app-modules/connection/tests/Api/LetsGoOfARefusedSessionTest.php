<?php

declare(strict_types=1);

namespace Modules\Connection\Tests\Api;

use function expect;
use function it;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\Whose;

use function str_repeat;

use Tests\Support\Fakes\AKeychainInMemory;

/** The attic, which a session was sent to and refused by. */
function theAtticThatRefused(): Stack
{
    return Stack::of(
        StackId::saidBy('5e1d7c3a9b2f4086a1c3e5f7b9d02468'),
        StackName::of('The attic'),
        Address::of('https://192.168.1.43'),
        Fingerprint::of(str_repeat('c', Fingerprint::CHARACTERS)),
    );
}

/** What a screen does with a refusal of the session it sent, over the keychain given. */
function aRefusalOf(Session $sent, AKeychainInMemory $sessions): void
{
    $screen = new readonly class ($sessions) {
        use LetsGoOfARefusedSession;

        public function __construct(private AKeychainInMemory $storage) {}

        public function refused(Session $sent): void
        {
            $this->letGoOfTheSession(Obstacle::of(KindOfObstacle::CredentialWasRefused), theAtticThatRefused(), $sent);
        }
    };

    $screen->refused($sent);
}

it('lets go of the session the stack refused', function (): void {
    $sent = Session::of('the-session-that-was-sent');
    $sessions = AKeychainInMemory::working();
    $sessions->keep(theAtticThatRefused()->id(), $sent, Whose::theOperator());

    aRefusalOf($sent, $sessions);

    expect($sessions->isHolding(theAtticThatRefused()->id()))->toBeFalse();
});

it('keeps a session signed in since, when the one sent before it is refused', function (): void {
    $sessions = AKeychainInMemory::working();
    $sessions->keep(theAtticThatRefused()->id(), Session::of('the-session-signed-in-since'), Whose::theOperator());

    aRefusalOf(Session::of('the-session-that-was-sent'), $sessions);

    expect($sessions->isHolding(theAtticThatRefused()->id()))->toBeTrue();
});
