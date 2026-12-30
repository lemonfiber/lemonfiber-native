<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\EnvelopeIsNotRead;
use Modules\Kernel\Api\WireVersion;

/**
 * The one gate every answer passes before anything reads it.
 *
 * An envelope whose wire version this app does not support is refused.
 * Here rather than in each translator, because "each translator checks" is the
 * arrangement that holds until somebody adds the third one — and the failure of
 * the missing check is not an error, it is a field read out of a payload whose
 * meaning changed, handed to a screen as a fact.
 *
 * **It answers with the envelope it was given**, its titles and descriptions on
 * one line ({@see ProseOnOneLine}). A guard that returned nothing
 * would be a statement a reader can delete without the line beneath it
 * changing; written this way, `self::payload(Wire::checked($envelope))` cannot
 * be shortened without removing the check on purpose.
 *
 * The version is checked and then dropped. Nothing downstream branches on it,
 * because there is one version — and the day there are two, the translator that
 * needs to know will ask {@see WireVersion} rather than re-derive it from an
 * integer.
 */
final readonly class Wire
{
    /**
     * @param Envelope<mixed> $envelope
     * @return Envelope<mixed>
     */
    public static function checked(Envelope $envelope): Envelope
    {
        WireVersion::tryFrom($envelope->apiVersion)
            ?? throw EnvelopeIsNotRead::inVersion($envelope->apiVersion);

        return new Envelope($envelope->apiVersion, $envelope->kind, ProseOnOneLine::in($envelope->kind, $envelope->data), $envelope->host, $envelope->job);
    }
}
