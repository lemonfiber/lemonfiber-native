<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/** What somebody is handed to get in with, as the operator reads it once. */
final readonly class AWayInAsShown
{
    /**
     * @param ALinkToHandAsShown|null $app        the link that opens it in the app, where there is one
     * @param ALinkToHandAsShown|null $web        the personal link's page, where there is one
     * @param string                  $typingSaid the catalogue key for whether what is typed on that page is encrypted, or empty where there is no page
     * @param AgoAsShown              $until      how long the page's link still works, saying nothing where there is none
     * @param string                  $code       the one-time code in two groups, or empty where none was asked for
     */
    public function __construct(
        public ?ALinkToHandAsShown $app,
        public ?ALinkToHandAsShown $web,
        public string $typingSaid,
        public AgoAsShown $until,
        public string $code,
    ) {}
}
