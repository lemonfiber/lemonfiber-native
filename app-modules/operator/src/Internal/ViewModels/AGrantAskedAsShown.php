<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One credential, another service's or the operator's own, an install would hand a third-party plugin, with its own switch apart from the offer.
 *
 * Named and never shown by its value. The switch is named by its place among the install's approvals, as a value's is.
 */
final readonly class AGrantAskedAsShown
{
    /**
     * @param AGrantedCredentialAsShown $carries the credential and whose it is
     * @param string                    $fills   the capability of the plugin's own it would fill
     * @param ASwitchAsShown|null       $switch  its switch, or null where the screen offers none for it
     * @param string                    $notOffered the catalogue key said in place of its switch where whose it is or how it stands is a word this app has no word for, or empty
     */
    public function __construct(
        public AGrantedCredentialAsShown $carries,
        public string $fills,
        public ?ASwitchAsShown $switch,
        public string $notOffered = '',
    ) {}
}
