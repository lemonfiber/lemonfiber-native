<?php

declare(strict_types=1);

use Modules\Kernel\Api\ASignOut;
use Modules\Kernel\Api\HowASignOutWent;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\WhereASessionStands;
use Modules\Kernel\Api\WhereTheyWereSignedOut;

it('keeps each place in the stack\'s order, with how it went and the stack\'s sentence', function (): void {
    $places = WhereTheyWereSignedOut::of(
        ASignOut::at(WhereASessionStands::MediaServer, HowASignOutWent::SignedOut, 'Signed out of Jellyfin.'),
        ASignOut::at(WhereASessionStands::RequestService, HowASignOutWent::StillSignedIn, 'Still signed in to Seerr.'),
    );
    $kept = [];

    foreach ($places as $place) {
        $kept[] = [$place->place(), $place->went(), $place->said()];
    }

    expect($kept)->toBe([
        [WhereASessionStands::MediaServer, HowASignOutWent::SignedOut, 'Signed out of Jellyfin.'],
        [WhereASessionStands::RequestService, HowASignOutWent::StillSignedIn, 'Still signed in to Seerr.'],
    ])->and($places)->toHaveCount(2);
});

it('is everywhere only where every place it named says signed out', function (bool $everywhere, HowASignOutWent ...$went): void {
    $places = array_map(static fn(HowASignOutWent $one): ASignOut => ASignOut::at(WhereASessionStands::Lemonfiber, $one, 'In the stack\'s words.'), array_values($went));

    expect(WhereTheyWereSignedOut::of(...$places)->isEverywhere())->toBe($everywhere);
})->with([
    'all of them' => [true, HowASignOutWent::SignedOut, HowASignOutWent::SignedOut],
    'one still signed in' => [false, HowASignOutWent::SignedOut, HowASignOutWent::StillSignedIn],
    'one not known' => [false, HowASignOutWent::NotKnown, HowASignOutWent::SignedOut],
    'one in another word' => [false, HowASignOutWent::Something],
    'no place named' => [false],
]);

it('refuses a place the stack said nothing about', function (): void {
    expect(static fn(): ASignOut => ASignOut::at(WhereASessionStands::Lemonfiber, HowASignOutWent::SignedOut, ' '))->toThrow(InvitationSaysNothing::class, '`signed_out`');
});
