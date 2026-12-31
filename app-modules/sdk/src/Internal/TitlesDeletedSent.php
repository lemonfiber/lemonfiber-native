<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AnAmountOfRoom;
use Modules\Kernel\Api\ATitleDeleted;
use Modules\Kernel\Api\HowADeletionEnded;
use Modules\Kernel\Api\TheFilesHeld;
use Modules\Kernel\Api\TheTitlesDeleted;
use Modules\Kernel\Api\UnitOfTitle;
use Modules\Kernel\Api\WhatBecameOfTheFiles;
use Modules\Sdk\Api\DeletionWireField;
use Modules\Sdk\Api\StateWireField;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireNumber;

/** The titles whose files putting a run back deletes, read the same way from every report that names them. */
final readonly class TitlesDeletedSent
{
    /**
     * Each, in the stack's order, or none where it named none.
     *
     * @param array<mixed> $data
     */
    public static function in(array $data, InvalidArgumentException $refused): TheTitlesDeleted
    {
        $titles = [];

        foreach (Optional::rows($data, DeletionWireField::Deletes, $refused) as $row) {
            $titles[] = is_array($row) ? self::one($row, $refused) : throw $refused;
        }

        return TheTitlesDeleted::of(...$titles);
    }

    /**
     * One title, with what became of its files where its curator was asked.
     *
     * @param array<mixed> $row
     */
    public static function one(array $row, InvalidArgumentException $refused): ATitleDeleted
    {
        $unit = Required::rows($row, StateWireField::Unit, $refused);
        $title = ATitleDeleted::held(
            Required::text($row, WireField::Title, $refused),
            TheWord::in(UnitOfTitle::tryFrom(Required::text($unit, StateWireField::Unit, $refused)), UnitOfTitle::Something),
            Required::text($row, WireField::Target, $refused),
            self::files($row, $refused),
        );
        $became = Optional::table($row, DeletionWireField::Became, $refused);

        return $became === [] ? $title : $title->becoming(self::became($became, $refused));
    }

    /** @param array<mixed> $became */
    private static function became(array $became, InvalidArgumentException $refused): WhatBecameOfTheFiles
    {
        $ended = TheWord::in(HowADeletionEnded::tryFrom(Required::text($became, WireField::Outcome, $refused)), HowADeletionEnded::Something);

        return match ($ended) {
            HowADeletionEnded::Kept => WhatBecameOfTheFiles::kept(TheFilesHeld::counted(Required::count($became, WireField::Files, $refused), AnAmountOfRoom::of(Required::count($became, WireNumber::Bytes, $refused), WireNumber::Bytes->value))),
            HowADeletionEnded::Unread => WhatBecameOfTheFiles::unread(Required::text($became, WireField::Why, $refused)),
            HowADeletionEnded::Gone, HowADeletionEnded::Something => WhatBecameOfTheFiles::ended($ended),
        };
    }

    /** @param array<mixed> $row */
    private static function files(array $row, InvalidArgumentException $refused): TheFilesHeld
    {
        $files = Optional::number($row, WireField::Files, $refused);

        if ($files === null) {
            return TheFilesHeld::uncounted(Optional::text($row, DeletionWireField::Uncounted, $refused));
        }

        return $files < 0 ? throw $refused : TheFilesHeld::counted($files, self::size($row, $refused));
    }

    /** @param array<mixed> $row */
    private static function size(array $row, InvalidArgumentException $refused): AnAmountOfRoom
    {
        $bytes = Optional::number($row, WireNumber::Bytes, $refused);

        return match (true) {
            $bytes === null => AnAmountOfRoom::unread(),
            $bytes < 0 => throw $refused,
            default => AnAmountOfRoom::of($bytes, WireNumber::Bytes->value),
        };
    }
}
