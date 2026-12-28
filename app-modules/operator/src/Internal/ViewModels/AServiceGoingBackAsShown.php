<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/** What undoing an update does with the data of one service, as the lines a screen draws. */
final readonly class AServiceGoingBackAsShown
{
    /**
     * @param string     $said         the catalogue key naming `:service`, and `:ago` where its data goes back
     * @param string     $service      the service
     * @param AgoAsShown $backTo       how long ago the moment is its data goes back to, or saying nothing where it stays
     * @param string     $setAsideSaid the catalogue key for what it stored since, or empty where its data stays
     * @param string     $accountsSaid the catalogue key for the household's accounts going back too, or empty where they do not
     */
    public function __construct(
        public string $said,
        public string $service,
        public AgoAsShown $backTo,
        public string $setAsideSaid,
        public string $accountsSaid,
    ) {}
}
