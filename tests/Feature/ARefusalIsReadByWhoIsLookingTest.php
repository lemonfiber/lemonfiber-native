<?php

declare(strict_types=1);

use Modules\Design\Api\WhoseTheme;
use Modules\Household\Internal\ViewModels\WhatStoppedAMember;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\WhatTheHouseholdWasTold;
use Modules\Operator\Internal\Presenters\HowARefusalReads;
use Tests\Support\AProblemSent;
use Tests\Support\WhatMarkupDraws;

// One sentence a stack refused with, broken over two lines and holding two
// spaces in a row, as each of the two people it can reach is shown it.

const AS_THE_STACK_SENT_IT = "Asking isn't\nready  yet.";

it('reaches a member on one line', function (): void {
    $stopped = WhatStoppedAMember::by(Obstacle::of(KindOfObstacle::MediaServerDidNotAnswer)->withWhatTheHouseholdWasTold(WhatTheHouseholdWasTold::said(AS_THE_STACK_SENT_IT, "Try again\n a little  later.")));
    $drawn = json_encode(WhatMarkupDraws::drawnIn(WhoseTheme::Member, '<x-household::what-stood-in-the-way :stopped="$stopped" />', ['stopped' => $stopped]));

    expect($drawn)->toContain('Asking isn\'t ready yet.')->toContain('Try again a little later.');
});

it('reaches an operator as it was sent', function (): void {
    $refused = new HowARefusalReads()->inItsWords(AProblemSent::read(AS_THE_STACK_SENT_IT));
    $drawn = json_encode(WhatMarkupDraws::drawnIn(WhoseTheme::Operator, '<x-operator::refused-in-its-words :refused="$refused" />', ['refused' => $refused]));

    expect($drawn)->toContain('Asking isn\'t\nready  yet.');
});
