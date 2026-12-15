<?php

declare(strict_types=1);

namespace Modules\Dx\Internal;

use function is_array;

use Modules\Sdk\Api\WireMoment;

/**
 * A renewal a stand-in answers `spoke` with, as a reader takes it.
 *
 * The `renewed` envelope's own declaration, corrected in the one field it types
 * only as text: a synthesised day is the words `Lasts until`, and it becomes
 * {@see LongAfterAnyRun}'s, so a stand-in's renewed grant has never lapsed.
 */
final readonly class ARenewalAsItReads
{
    /**
     * The envelope, corrected.
     *
     * @param  array<string, mixed> $envelope the envelope as synthesised from the declaration
     * @return array<string, mixed>
     */
    public static function from(array $envelope): array
    {
        $data = $envelope['data'];
        $renewal = is_array($data) ? $data : [];
        $envelope['data'] = [...$renewal, WireMoment::LastsUntil->value => LongAfterAnyRun::DAY];

        return $envelope;
    }
}
