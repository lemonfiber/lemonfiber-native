<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AServiceThatDidNotStayUp;
use Modules\Kernel\Api\HowAServiceFell;
use Modules\Kernel\Api\TheLastLines;
use Modules\Kernel\Api\TheServicesThatDidNotStayUp;
use Modules\Sdk\Api\StateWireField;
use Modules\Sdk\Api\WireField;

/** The services a start brought up that did not stay up, as its report carries them. */
final readonly class TheServicesThatDidNotStayUpSent
{
    /**
     * Each, in the stack's order, or none where it named none.
     *
     * @param array<mixed> $data
     */
    public static function in(array $data, InvalidArgumentException $refused): TheServicesThatDidNotStayUp
    {
        $fell = [];

        foreach (Optional::rows($data, StateWireField::Down, $refused) as $row) {
            if (! is_array($row)) {
                throw $refused;
            }

            $fell[] = AServiceThatDidNotStayUp::called(
                Required::text($row, WireField::Name, $refused),
                TheWord::in(HowAServiceFell::tryFrom(Required::text($row, StateWireField::How, $refused)), HowAServiceFell::Something),
                Optional::text($row, WireField::Because, $refused),
                TheLastLines::these(...Optional::texts($row, WireField::Said, $refused)),
            );
        }

        return TheServicesThatDidNotStayUp::of(...$fell);
    }
}
