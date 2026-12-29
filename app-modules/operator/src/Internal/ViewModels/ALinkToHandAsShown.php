<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One link to hand somebody, as text and as a code to scan. */
final readonly class ALinkToHandAsShown
{
    /**
     * @param string           $url  the link, exactly as the stack sent it
     * @param list<list<bool>> $code the link as squares, dark where true, row by row; empty where none could be drawn
     */
    public function __construct(public string $url, public array $code) {}
}
