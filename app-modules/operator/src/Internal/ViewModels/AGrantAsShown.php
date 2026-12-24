<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/**
 * One grant of a credential to a third-party plugin, flattened for a template.
 *
 * There is no field for a value: a credential is named and never shown.
 */
final readonly class AGrantAsShown
{
    /**
     * @param ?int                      $which    its place among the grants the stack listed, which ending or giving it is tapped with, or nothing where it is drawn on its own
     * @param string                    $plugin   the plugin it is granted to
     * @param AGrantedCredentialAsShown $carries  the credential it carries and whose it is
     * @param string                    $fills    the capability of the plugin's own it fills
     * @param AgoAsShown                $approved how long ago the operator approved it, or nothing where the stack does not say
     * @param bool                      $waiting  whether it waits for the operator to grant it, rather than being granted
     * @param string                    $named    the name the stack gives it, `<setting>@<plugin>`, which opens giving it
     * @param bool                      $somehow  whether it stands in a word this app has no word for, so it is said to be neither granted nor waiting
     * @param string                    $notOffered the catalogue key saying ending or giving it is not offered for a word this app has no word for, or empty
     */
    public function __construct(
        public ?int $which,
        public string $plugin,
        public AGrantedCredentialAsShown $carries,
        public string $fills,
        public AgoAsShown $approved,
        public bool $waiting,
        public string $named,
        public bool $somehow = false,
        public string $notOffered = '',
    ) {}
}
