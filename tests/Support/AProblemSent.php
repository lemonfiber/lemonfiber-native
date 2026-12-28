<?php

declare(strict_types=1);

namespace Tests\Support;

use function json_encode;

use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Saloon\Http\Faking\MockResponse;

use function sprintf;

/** One problem a stack refuses with, as it travels and as the app reads it. */
final readonly class AProblemSent
{
    private const string MEANING = 'Nothing was changed.';

    private const string FIRST = 'Look at what is there now';

    private const string SECOND = 'Do it at the terminal';

    private const string COMMAND = 'lemonfiber doctor';

    /** The error envelope a stack answers with. */
    public static function answered(string $summary, int $status): MockResponse
    {
        return MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'error', 'data' => [
            'code' => 'NEWER-1',
            'severity' => 'error',
            'state' => 'actionable',
            'summary' => $summary,
            'meaning' => self::MEANING,
            'remedies' => [['action' => self::FIRST], ['action' => self::SECOND, 'detail' => self::COMMAND]],
        ]]), $status);
    }

    /** The same problem, read. */
    public static function read(string $summary): ARefusalInItsWords
    {
        return ARefusalInItsWords::said($summary, self::MEANING, WhatTheRefusalNamed::nothing(), Remedy::of(self::FIRST), Remedy::pointing(self::SECOND, self::COMMAND));
    }

    /**
     * What a screen owes the operator of it: its sentence, what it means, and both ways out with the command.
     *
     * @return list<string>
     */
    public static function drawnAs(string $summary): array
    {
        return [
            $summary,
            self::MEANING,
            Catalogue::line('stacks.refusal.remedy', ['remedy' => self::FIRST]),
            Catalogue::line('stacks.refusal.or', ['remedy' => self::SECOND]),
            self::COMMAND,
        ];
    }

    /** All it says, as one line a contract compares. */
    public static function whole(ARefusalInItsWords $why): string
    {
        return sprintf('%s / %s / %s', $why->summary(), $why->meaning(), WaysOut::of($why));
    }
}
