<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;
use function is_string;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\SubtitleFlagEnvelope;
use Modules\Kernel\Api\WhatCameOfTheFlag;
use Modules\Sdk\Api\Fields\SubtitleFlagField;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

/**
 * Reads what came of a flag out of the `subtitle-flag` envelope.
 */
final readonly class WhatFlaggingCameTo
{
    /**
     * What the envelope says came of the flag.
     *
     * @param Envelope<mixed> $envelope the `subtitle-flag` envelope the action answered with
     */
    public static function in(Envelope $envelope): WhatCameOfTheFlag
    {
        $data = self::payload(Wire::checked($envelope));
        $said = is_array($data) && array_key_exists(SubtitleFlagField::Flagged->value, $data) ? $data[SubtitleFlagField::Flagged->value] : null;

        return is_string($said) ? TheWord::in(WhatCameOfTheFlag::tryFrom($said), WhatCameOfTheFlag::Something) : throw FlagIsUnreadable::missing(SubtitleFlagField::Flagged);
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return SubtitleFlagEnvelope::in($envelope)->data;
    }
}
