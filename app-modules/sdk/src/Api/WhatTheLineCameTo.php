<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_filter;
use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\BandwidthEnvelope;
use Modules\Kernel\Api\AClientsHolding;
use Modules\Kernel\Api\ADirectionHeld;
use Modules\Kernel\Api\ARateGiven;
use Modules\Kernel\Api\TheLineAsChanged;
use Modules\Kernel\Api\WhatADownloadClientSaid;
use Modules\Kernel\Api\WhatALimitCameTo;
use Modules\Kernel\Api\WhatTheLineRunDid;
use Modules\Kernel\Api\WhereALiftStands;
use Modules\Kernel\Api\WhichRate;
use Modules\Sdk\Api\Fields\BandwidthField;
use Modules\Sdk\Internal\APath;
use Modules\Sdk\Internal\HowAClientAnswered;
use Modules\Sdk\Internal\HowALiftStood;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

/**
 * The `bandwidth` envelope a run of the line's action answered with: the line, what the run did, each client's answer, and where a lift stands.
 *
 * The line itself is {@see HowTheLineIs}' reading; this reads what that one
 * leaves to the surface that changes the line. Anything the kernel would
 * refuse is refused whole with {@see BandwidthIsUnreadable}.
 */
final readonly class WhatTheLineCameTo
{
    /**
     * The report, refused whole where any part of it cannot be read.
     *
     * @param Envelope<mixed> $envelope the `bandwidth` envelope a finished job answered with
     */
    public static function in(Envelope $envelope): TheLineAsChanged
    {
        $data = self::payload($envelope);
        $clients = [];

        foreach (Required::rows($data, WireField::Clients, BandwidthIsUnreadable::missing(WireField::Clients->value)) as $position => $row) {
            $clients[] = self::client($row, APath::beneath(WireField::Clients->value, $position));
        }

        return TheLineAsChanged::said(
            HowTheLineIs::in($envelope),
            WhatTheLineRunDid::said(
                Required::flag($data, WireField::Rehearsed, BandwidthIsUnreadable::missing(WireField::Rehearsed->value)),
                Required::flag($data, WireField::Applied, BandwidthIsUnreadable::missing(WireField::Applied->value)),
            ),
            self::lift($data),
            ...$clients,
        );
    }

    /**
     * The payload, as it actually arrived, for {@see HowTheLineIs::payload()}'s reason.
     *
     * @param  Envelope<mixed> $envelope
     * @return array<mixed>
     */
    private static function payload(Envelope $envelope): array
    {
        $data = self::data(Wire::checked($envelope));

        if (! is_array($data)) {
            throw BandwidthIsUnreadable::missing(WireField::Data->value);
        }

        return $data;
    }

    /** @param Envelope<mixed> $envelope */
    private static function data(Envelope $envelope): mixed
    {
        return BandwidthEnvelope::in($envelope)->data;
    }

    private static function client(mixed $row, string $where): AClientsHolding
    {
        if (! is_array($row)) {
            throw BandwidthIsUnreadable::missing($where);
        }

        $client = Required::text($row, WireField::Client, BandwidthIsUnreadable::missing(APath::beneath($where, WireField::Client->value)));
        $pulling = self::pulling($row, APath::beneath($where, BandwidthField::Pulling->value));
        $answerAt = APath::beneath($where, BandwidthField::Answer->value);
        $answer = Required::rows($row, BandwidthField::Answer, BandwidthIsUnreadable::missing($answerAt));
        $shape = Required::text($answer, WireField::Answered, BandwidthIsUnreadable::missing(APath::beneath($answerAt, WireField::Answered->value)));

        return match (TheWord::in(HowAClientAnswered::tryFrom($shape), HowAClientAnswered::Something)) {
            HowAClientAnswered::Held => AClientsHolding::answered(
                $client,
                $pulling,
                self::direction($answer, StateWireField::Down, $answerAt),
                self::direction($answer, BandwidthField::Up, $answerAt),
            ),
            HowAClientAnswered::Silent => AClientsHolding::silent($client, $pulling, Required::text($answer, WireField::Said, BandwidthIsUnreadable::missing(APath::beneath($answerAt, WireField::Said->value)))),
            HowAClientAnswered::Something => AClientsHolding::somethingElse($client, $pulling),
        };
    }

    /** @param array<mixed> $answer */
    private static function direction(array $answer, NamesAWireField $direction, string $answerAt): ADirectionHeld
    {
        $where = APath::beneath($answerAt, $direction->value);
        $held = Required::rows($answer, $direction, BandwidthIsUnreadable::missing($where));
        $verdictAt = APath::beneath($where, WireField::Verdict->value);
        $verdict = Required::text($held, WireField::Verdict, BandwidthIsUnreadable::missing($verdictAt));

        $rates = array_filter([
            self::rate($held, $where, WireField::Asked, WhichRate::Asked),
            self::rate($held, $where, StateWireField::Accepted, WhichRate::Accepted),
            self::rate($held, $where, BandwidthField::Moving, WhichRate::Moving),
        ]);

        return ADirectionHeld::said(
            TheWord::in(WhatALimitCameTo::tryFrom($verdict), WhatALimitCameTo::Something),
            ...$rates,
        );
    }

    /** @param array<mixed> $held */
    private static function rate(array $held, string $where, NamesAWireField $field, WhichRate $which): ?ARateGiven
    {
        $given = Optional::number($held, $field, BandwidthIsUnreadable::missing(APath::beneath($where, $field->value)));

        return $given === null ? null : ARateGiven::of($which, $given);
    }

    /** @param array<mixed> $row */
    private static function pulling(array $row, string $where): WhatADownloadClientSaid
    {
        $said = Optional::text($row, BandwidthField::Pulling, BandwidthIsUnreadable::missing($where));

        if ($said === '') {
            return WhatADownloadClientSaid::Unsaid;
        }

        return match (TheWord::in(WhatADownloadClientSaid::tryFrom($said), WhatADownloadClientSaid::Something)) {
            WhatADownloadClientSaid::Fetching => WhatADownloadClientSaid::Fetching,
            WhatADownloadClientSaid::Stopped => WhatADownloadClientSaid::Stopped,
            WhatADownloadClientSaid::Unsaid, WhatADownloadClientSaid::Something => WhatADownloadClientSaid::Something,
        };
    }

    /** @param array<mixed> $data */
    private static function lift(array $data): WhereALiftStands
    {
        $respite = Required::rows($data, BandwidthField::Respite, BandwidthIsUnreadable::missing(BandwidthField::Respite->value));
        $standingAt = WireField::Standing->under(BandwidthField::Respite);
        $standing = Required::text($respite, WireField::Standing, BandwidthIsUnreadable::missing($standingAt));
        $says = Optional::text($data, BandwidthField::RespiteSays, BandwidthIsUnreadable::missing(BandwidthField::RespiteSays->value));

        return match (TheWord::in(HowALiftStood::tryFrom($standing), HowALiftStood::Something)) {
            HowALiftStood::None => WhereALiftStands::none(),
            HowALiftStood::InForce => WhereALiftStands::inForce(self::seconds($respite), $says),
            HowALiftStood::Expired => WhereALiftStands::expired(self::seconds($respite), $says),
            HowALiftStood::Something => WhereALiftStands::somethingElse($says),
        };
    }

    /** @param array<mixed> $respite */
    private static function seconds(array $respite): int
    {
        return Required::number($respite, WireNumber::Seconds, BandwidthIsUnreadable::missing(WireNumber::Seconds->under(BandwidthField::Respite)));
    }
}
