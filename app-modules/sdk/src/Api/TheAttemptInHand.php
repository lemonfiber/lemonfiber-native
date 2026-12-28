<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function hash;
use function hash_equals;
use function json_encode;

use const JSON_THROW_ON_ERROR;

use Lemonfiber\Sdk\ActionRequest;
use Modules\Kernel\Api\IdempotencyKey;
use Modules\Kernel\Api\Stack;

/**
 * The last thing somebody confirmed that no stack has answered yet, and the key it was sent under.
 *
 * An act whose answer was lost may have been carried out. Confirming the same
 * thing again on the same screen is that same attempt, so it goes out under
 * the same key and the stack carries it out once. Nothing here sends anything:
 * a key is only ever used by a person confirming again.
 *
 * **One, and never a list.** Something else confirmed since is a decision made
 * after this one, so pausing, resuming and pausing again is three attempts
 * even where the first was never answered.
 *
 * **Let go of** once the stack answered, once something else is confirmed, and
 * once another screen comes to the front.
 *
 * What was asked is held as a digest, since a request can carry a secret.
 */
final class TheAttemptInHand
{
    private string $asked = '';

    private ?IdempotencyKey $key = null;

    /** The key this is sent under: the one in hand where this is what it names, and otherwise the fresh one, held from here on. */
    public function named(Stack $stack, ActionRequest $action, IdempotencyKey $fresh): IdempotencyKey
    {
        $asked = $this->digestOf($stack, $action);

        if ($this->key instanceof IdempotencyKey && hash_equals($this->asked, $asked)) {
            return $this->key;
        }

        $this->asked = $asked;
        $this->key = $fresh;

        return $fresh;
    }

    /** Hold nothing, so whatever is confirmed next is an attempt of its own, and say whether anything was held. */
    public function letGo(): bool
    {
        $held = $this->key instanceof IdempotencyKey;

        $this->asked = '';
        $this->key = null;

        return $held;
    }

    private function digestOf(Stack $stack, ActionRequest $action): string
    {
        return hash('sha256', json_encode([$stack->id()->stored(), $action->endpoint(), $action->payload()], JSON_THROW_ON_ERROR));
    }
}
