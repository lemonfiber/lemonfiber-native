<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What ending or giving one grant would come to, or came to, flattened for a template.
 */
final readonly class AGrantChangeAsShown
{
    /**
     * @param string           $how         the action asking the change
     * @param bool             $wasDone     whether the change was made, rather than only read
     * @param AGrantChangeSays $says        the catalogue keys this kind of change is said in
     * @param ALineToSay       $said        the credential, whose it is, the plugin and what it fills, in one line
     * @param AGrantAsShown    $grant       the grant it ends or gives
     * @param string           $restarts    the plugin's services it restarts, listed, or empty where none
     * @param string           $unrestarted why they did not restart, or empty
     * @param AnEndAsShown     $leaves      what ending it leaves with the plugin, which says nothing for a grant given
     */
    public function __construct(
        public string $how,
        public bool $wasDone,
        public AGrantChangeSays $says,
        public ALineToSay $said,
        public AGrantAsShown $grant,
        public string $restarts,
        public string $unrestarted,
        public AnEndAsShown $leaves,
    ) {}
}
