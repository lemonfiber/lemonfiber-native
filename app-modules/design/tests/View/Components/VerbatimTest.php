<?php

declare(strict_types=1);

use function json_encode;

use const JSON_UNESCAPED_SLASHES;

use Modules\Design\Api\Typeface;
use Modules\Design\Api\TypeSize;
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

it('keeps the spaces of a path or a command wherever one is drawn', function (string $markup): void {
    expect(json_encode(WhatMarkupDraws::drawn($markup), JSON_UNESCAPED_SLASHES))->toContain('/srv/my  media');
})->with([
    'verbatim' => ['<x-design::verbatim>{{ "/srv/my  media" }}</x-design::verbatim>'],
    'body' => ['<x-design::body>{{ "/srv/my  media" }}</x-design::body>'],
    'note' => ['<x-design::note>{{ "/srv/my  media" }}</x-design::note>'],
    'strong' => ['<x-design::strong>{{ "/srv/my  media" }}</x-design::strong>'],
    'a row' => ['<x-design::row headline="/srv/my  media" />'],
    'under a row' => ['<x-design::row headline="media" supporting="/srv/my  media" />'],
    'the operator\'s note' => ['<x-operator::note>{{ "/srv/my  media" }}</x-operator::note>'],
    'the operator\'s emphasis' => ['<x-operator::emphasis>{{ "/srv/my  media" }}</x-operator::emphasis>'],
]);
