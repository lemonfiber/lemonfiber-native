<?php

declare(strict_types=1);

namespace Tests\Support;

use function implode;
use function iterator_to_array;

use Modules\Kernel\Api\WhatTheProofsOwedCameTo;

use function sprintf;

/** What the proofs owed the services a settings act started came to, as a stack carries it on `entered` and `change`, and as a test reads it back. */
final readonly class TheProofsAnActOwed
{
    /**
     * An act that started sonarr and radarr, where a proof did not hold: radarr stopped again, sonarr left running, one proof that held, and why one went unkept.
     *
     * @return array<string, mixed>
     */
    public static function onTheWire(): array
    {
        return [
            'starts' => ['sonarr', 'radarr'],
            'proved' => [
                ['proof' => 'indexes', 'of' => 'radarr', 'establishes' => 'It reaches its indexer', 'asks' => 'GET /api/v3/indexer', 'why' => 'Nothing is found without one', 'came_to' => ['outcome' => 'failed', 'faults' => ['It answered 502']]],
                ['proof' => 'answers', 'of' => 'sonarr', 'establishes' => 'It answers on its port', 'asks' => 'GET /ping', 'why' => 'Nothing else works if it does not', 'came_to' => ['outcome' => 'passed']],
            ],
            'stopped' => ['radarr'],
            'unstopped' => [['service' => 'sonarr', 'because' => 'The engine did not answer the stop']],
            'unasked' => 'What the proofs came to could not be written to the record',
        ];
    }

    /** What was read, folded into one line. */
    public static function said(WhatTheProofsOwedCameTo $came): string
    {
        $proofs = [];

        foreach ($came->proved() as $proof) {
            $proofs[] = sprintf('%s of %s %s [%s]', $proof->proof(), $proof->service(), $proof->cameTo()->says()->value, implode(',', iterator_to_array($proof->cameTo()->said(), preserve_keys: false)));
        }

        $stopped = [];

        foreach ($came->stopped() as $service) {
            $stopped[] = $service->named();
        }

        $left = [];

        foreach ($came->unstopped() as $service) {
            $left[] = sprintf('%s (%s)', $service->service()->named(), $service->because());
        }

        return sprintf('proved %s; stopped %s; left running %s; unasked %s', implode(', ', $proofs), implode(', ', $stopped), implode(', ', $left), $came->unasked());
    }
}
