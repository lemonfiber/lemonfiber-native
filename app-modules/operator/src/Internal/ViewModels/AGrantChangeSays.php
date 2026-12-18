<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * The catalogue keys one kind of grant change is said in, for a template.
 */
final readonly class AGrantChangeSays
{
    /**
     * @param string $reading what the reading is headed, labelled as nothing changed yet
     * @param string $done    what the change is headed once made
     * @param string $restarts the line listing the plugin's services it restarts
     * @param string $stays   the line saying what the plugin keeps or gains meanwhile
     * @param string $agree   the label of the yes
     */
    public function __construct(
        public string $reading,
        public string $done,
        public string $restarts,
        public string $stays,
        public string $agree,
    ) {}
}
