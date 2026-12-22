<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\WhoseCredentialItIs;
use Modules\Operator\Internal\Listed;
use Modules\Operator\Internal\TheNamesOfYours;
use Modules\Operator\Internal\ViewModels\AGrantedCredentialAsShown;
use Modules\Operator\Internal\ViewModels\ALineToSay;

/**
 * Which credential a grant carries and whose it is, as every screen that shows or asks for a grant says it.
 *
 * One presenter for all of them, so the operator's own is said as theirs
 * wherever it is drawn and is nowhere given a service's name.
 */
final readonly class HowAGrantedCredentialReads
{
    public function __construct(private TheNamesOfYours $names) {}

    /** The credential that grant carries. */
    public function of(ACredentialGrant $grant): AGrantedCredentialAsShown
    {
        $yours = $grant->whose() === WhoseCredentialItIs::TheOperators;
        $called = $this->called($grant);
        $asking = $yours ? 'stacks.credentials.grants.handed_to' : 'stacks.credentials.grants.asks';

        return new AGrantedCredentialAsShown(
            called: $called,
            yours: $yours,
            said: $yours
                ? new ALineToSay('stacks.credentials.grants.yours', ['credential' => $called])
                : new ALineToSay('stacks.credentials.grants.of', ['credential' => $called, 'whose' => Listed::services($grant->ofService())]),
            asks: $grant->asks()->isEmpty()
                ? null
                : new ALineToSay($asking, ['asks' => Listed::services($grant->asks())]),
        );
    }

    /** What a change to that grant is about: the credential, whose it is, the plugin and what it fills, in one line. */
    public function changed(ACredentialGrant $grant): ALineToSay
    {
        $said = ['credential' => $this->called($grant), 'plugin' => $grant->plugin()->named(), 'fills' => $grant->fills()];

        return $grant->whose() === WhoseCredentialItIs::TheOperators
            ? new ALineToSay('stacks.credentials.change.grant_yours', $said)
            : new ALineToSay('stacks.credentials.change.grant', [...$said, 'whose' => Listed::services($grant->ofService())]);
    }

    /** What the credential is called: a service's by its setting, and the operator's own as the credentials read calls it. */
    private function called(ACredentialGrant $grant): string
    {
        return $grant->whose() === WhoseCredentialItIs::TheOperators ? $this->names->of($grant->credential()) : $grant->credential();
    }
}
