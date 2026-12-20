<?php

declare(strict_types=1);

use Modules\Kernel\Api\Category;
use Modules\Kernel\Api\Check;
use Modules\Kernel\Api\Code;
use Modules\Kernel\Api\Conclusion;
use Modules\Kernel\Api\Finding;
use Modules\Kernel\Api\Findings;
use Modules\Kernel\Api\Overall;
use Modules\Kernel\Api\Remedies;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\Report;
use Modules\Kernel\Api\Severity;
use Modules\Kernel\Api\Standing;
use Modules\Kernel\Api\WhatItSaysUnderneath;
use Modules\Kernel\Api\WhatTheCheckSaid;
use Modules\Kernel\Api\WhoPutItThere;
use Tests\Support\Fakes\AStackThatWasAsked;
use Tests\Support\TheHealthScreenOfTheLoft;
use Tests\Support\WhatTheDeviceWouldDraw;

// The VPN check asks the egress guard whether its tunnel is up before it compares
// addresses, and reports what the guard said as `vpn.tunnel-up`: a failure where
// the guard said its tunnel is down, and unverified, with the stack's sentence,
// where the guard could not be asked. Health draws both as the stack wrote them.

/** The check a guard's answer is reported under, as the stack names it. */
const THE_TUNNEL_CHECK = 'vpn.tunnel-up';

/** What the stack says where the guard could not be asked. */
const THE_GUARD_COULD_NOT_BE_ASKED = 'the egress guard could not be asked whether its tunnel is up: it did not answer within 5 seconds';

/** A run holding only what the guard was asked, as a case says. */
function aRunAskingTheGuard(Conclusion $conclusion, WhatTheCheckSaid $said): Report
{
    return Report::of(Overall::Degraded, Findings::of(
        Finding::of(Check::of(THE_TUNNEL_CHECK), Category::Vpn, 'The egress guard answers whether its tunnel is up', $conclusion, $said, WhoPutItThere::bundled()),
    ));
}

it('draws a guard that could not be asked as unverified, in the stack\'s own sentence', function (): void {
    $screen = TheHealthScreenOfTheLoft::theHealthScreen(AStackThatWasAsked::saying(aRunAskingTheGuard(
        Conclusion::Unverified,
        WhatTheCheckSaid::couldNotSay(THE_GUARD_COULD_NOT_BE_ASKED, Remedies::of(Remedy::of('Check that the egress guard is running'))),
    )));
    [$row] = $screen->findings();

    expect($row->meaning)->toBe(THE_GUARD_COULD_NOT_BE_ASKED)
        ->and($row->verdict)->toBe(Conclusion::Unverified->saidOnTheScreen())
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(THE_GUARD_COULD_NOT_BE_ASKED, 'Check that the egress guard is running');
});

it('draws a guard that answered its tunnel down as the failure the stack names, by its code', function (): void {
    $screen = TheHealthScreenOfTheLoft::theHealthScreen(AStackThatWasAsked::saying(aRunAskingTheGuard(
        Conclusion::Failed,
        WhatTheCheckSaid::wentWrong(
            Code::of('VPN-9'),
            'It answered over its contract that its tunnel carries no traffic.',
            Remedies::of(Remedy::of('Check the VPN\'s endpoint and credentials, then read its logs')),
            Severity::Error,
            Standing::Guided,
            WhatItSaysUnderneath::none(),
        ),
    )));
    [$row] = $screen->findings();

    expect([$row->code, $row->meaning])->toBe(['VPN-9', 'It answered over its contract that its tunnel carries no traffic.'])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain('It answered over its contract that its tunnel carries no traffic.');
});
