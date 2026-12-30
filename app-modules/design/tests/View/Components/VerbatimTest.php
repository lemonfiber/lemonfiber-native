<?php

declare(strict_types=1);

use Modules\Design\Api\Typeface;
use Modules\Design\Api\TypeSize;
use Modules\Design\Api\WhoseTheme;
use Tests\Support\WhatMarkupDraws;
use Tests\TestCase;

// A render needs the view factory, the component namespace and the precompiler,
// so the application is booted.
uses(TestCase::class);

it('sets what a machine wrote in the figures face at the caption size', function (): void {
    $line = WhatMarkupDraws::drawn('<x-design::verbatim>GET /health 200</x-design::verbatim>');

    expect(data_get($line, 'props.font_name'))->toBe(Typeface::Figures->value)
        ->and(data_get($line, 'props.font_size'))->toEqual(TypeSize::Caption->points());
});

it('draws every text an operator is shown as it was sent, and every one a member is shown on one line', function (string $markup): void {
    $data = ['said' => "Asking isn't\nready  yet"];
    $drawn = static fn(WhoseTheme $theme): string => (string) json_encode(WhatMarkupDraws::drawnIn($theme, $markup, $data), JSON_UNESCAPED_SLASHES);

    expect($drawn(WhoseTheme::Operator))->toContain('Asking isn\'t\nready  yet')
        ->and($drawn(WhoseTheme::Member))->toContain('Asking isn\'t ready yet')
        ->and($drawn(WhoseTheme::Member))->not->toContain('ready  yet');
})->with([
    'verbatim' => ['<x-design::verbatim>{{ $said }}</x-design::verbatim>'],
    'body' => ['<x-design::body>{{ $said }}</x-design::body>'],
    'note' => ['<x-design::note>{{ $said }}</x-design::note>'],
    'strong' => ['<x-design::strong>{{ $said }}</x-design::strong>'],
    'heading' => ['<x-design::heading>{{ $said }}</x-design::heading>'],
    'title' => ['<x-design::title>{{ $said }}</x-design::title>'],
    'standing' => ['<x-design::standing :said="$said" tone="fine" />'],
    'a section' => ['<x-design::section :label="$said"></x-design::section>'],
    'a row' => ['<x-design::row :headline="$said" />'],
    'under a row' => ['<x-design::row headline="media" :supporting="$said" />'],
    'beside a row' => ['<x-design::row headline="media" :trailing="$said" />'],
    'a row\'s badge' => ['<x-design::row headline="media" :badge="$said" tap="open()" />'],
    'a link' => ['<x-design::link :label="$said" tap="open()" />'],
    'a marked line' => ['<x-design::marked-line :line="$said" tone="fine" word="Fine" />'],
    'an action' => ['<x-design::action :label="$said" tap="open()" />'],
    'a chip' => ['<x-design::chip :label="$said" tap="open()" />'],
    'a toggle' => ['<x-design::toggle :label="$said" tap="open()" />'],
]);

it('keeps the line ends a text was written with where a screen says they are meant', function (): void {
    expect(json_encode(WhatMarkupDraws::drawnIn(WhoseTheme::Member, '<x-design::body as-sent>{{ $said }}</x-design::body>', ['said' => "Not this month.\nAsk again in May."])))->toContain('Not this month.\nAsk again in May.');
});

it('draws a text no shared component carries on one line, for whoever is looking', function (WhoseTheme $whose): void {
    expect(json_encode(WhatMarkupDraws::drawnIn($whose, '<native:text>{{ $said }}</native:text>', ['said' => "Alien\n  Resurrection"])))->toContain('Alien Resurrection');
})->with([WhoseTheme::Member, WhoseTheme::Operator]);
