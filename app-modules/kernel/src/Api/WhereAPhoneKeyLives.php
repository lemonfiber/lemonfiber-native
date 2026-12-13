<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where a device key lives, as its attestation said when the stack registered it: a phone's, or a browser's.
 *
 * The wire's five words, held to the contract by `EveryWireValueIsACaseTest`. Software is not
 * among them: the stack refuses a key that lives there.
 */
enum WhereAPhoneKeyLives: string
{
    /** A separate secure chip on an Android phone, as the hardware attested. */
    case StrongBox = 'strongbox';

    /** The Secure Enclave of an iPhone: App Attest vouched that the genuine app placed it there. */
    case Enclave = 'enclave';

    /** The processor's trusted environment on an Android phone, as the hardware attested. */
    case TrustedEnvironment = 'tee';

    /** A security key attached to the device a browser runs on, as the authenticator metadata says of its model. */
    case SecurityKey = 'security-key';

    /** An authenticator built into the device a browser runs on, as the authenticator metadata says of its model. */
    case Platform = 'platform';

    /** Whether a phone keeps it, rather than a browser's authenticator. */
    public function isOnAPhone(): bool
    {
        return match ($this) {
            self::StrongBox, self::Enclave, self::TrustedEnvironment => true,
            self::SecurityKey, self::Platform => false,
        };
    }

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return sprintf('stacks.phone_keys.lives.%s', $this->value);
    }
}
