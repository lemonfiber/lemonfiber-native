<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AClientThatDidNotSay;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheClientsThatDidNotSay;
use Modules\Kernel\Api\WhyAClientDidNotSay;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;

/** The download clients that did not say what they are downloading, as each answer that names them carries them. */
final readonly class TheClientsThatDidNotSaySent
{
    /**
     * Those under that field, in the stack's order, or none where it left the field out.
     *
     * @param array<mixed> $table
     */
    public static function under(array $table, NamesAWireField $field, InvalidArgumentException $refused): TheClientsThatDidNotSay
    {
        $clients = [];

        foreach (Optional::rows($table, $field, $refused) as $row) {
            if (! is_array($row)) {
                throw $refused;
            }

            $clients[] = AClientThatDidNotSay::because(
                ServiceId::called(Required::text($row, WireField::Service, $refused)),
                TheWord::in(WhyAClientDidNotSay::tryFrom(Required::text($row, WireField::Because, $refused)), WhyAClientDidNotSay::Something),
            );
        }

        return TheClientsThatDidNotSay::of(...$clients);
    }
}
