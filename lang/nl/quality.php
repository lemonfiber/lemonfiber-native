<?php

declare(strict_types=1);

return [

    // Wat er van de keuze werd. Een repetitie en een tegengehouden keuze hebben
    // elk een eigen zin, en geen van beide zegt dat de keuze is vastgelegd.
    'became' => [
        'shown' => 'Wat nu gekozen is',
        'recorded' => 'Vastgelegd: dit is nu gekozen',
        'rehearsed' => 'Een repetitie: er is niets vastgelegd',
        'pending' => 'Nog niet gekozen: dit is wat het zou betekenen',
        'unchanged' => 'Al gekozen: er was niets te wijzigen',
        'reapplied' => 'De voorinstelling is teruggezet over de configuratie die je bewerkte',
        'would-reapply' => 'Een repetitie: de voorinstelling terugzetten zou de configuratie die je bewerkte overschrijven, en er is niets geschreven',
        'synced' => 'Het verschil van elke beheerder met de voorinstelling is vastgelegd en toegepast',
        'would-sync' => 'Een repetitie: het verschil van elke beheerder met de voorinstelling staat hier, en er is niets geschreven',
    ],
    'asked_for' => 'Wat je vroeg',
    'agree' => 'Kies dit',
    'carrying' => [
        'taken_on' => 'Het formaat gaat naar de muziekdienst',
        'ended' => 'Of het gekozen is, is niet bekend: de stack heeft er geen uitkomst meer voor. Wat nu gekozen is, staat hieronder.',
        'moved' => 'Er is niets gekozen: waar je mee instemde is veranderd. Bekijk wat het nu zou doen.',
    ],

    'customised' => 'De kwaliteitsconfiguratie is met de hand bewerkt. Ze blijft zoals jij haar zette, en de voorinstelling gaat er niet over.',
    'not_put_back' => 'De voorinstelling terugzetten over je bewerkingen wordt hier niet aangeboden.',

    'for' => 'Voor :scope',
    'per_hour' => 'Omvang: :size',
    'transcodes_here' => 'Deze machine zou dit in software moeten transcoderen',
    'no_presets' => 'De stack meldt geen voorinstelling.',

    // Muziek heeft geen resolutie, en wordt gekozen naar formaat.
    'music' => [
        'heading' => 'Muziek, naar formaat',
        'targets' => 'Mikt op :targets',
        'unset' => 'Er is geen formaat gekozen voor muziek.',
        'replaces' => 'Komt in de plaats van :format',
    ],

    'choose' => [
        'heading' => 'Een voorinstelling kiezen',
        'kind' => 'Voor',
        'everything' => 'Alles',
        'preset' => 'Voorinstelling',
        'format' => 'Of een formaat voor muziek',
        'none_offered' => 'De stack biedt er geen aan',
        'act' => 'Bekijk het gevolg',
    ],

    'upgrade' => [
        'heading' => 'Wat er is verbeteren',
        'apart' => 'Los aangeboden, en per soort beschreven voordat er iets wordt opgehaald.',
        'describe' => 'Bekijk de verbetering',
        'described' => 'Wat verbeteren zou inhouden. Er is niets opgehaald.',
        'carried_out' => 'Verbeteren: wat het vragen om opnieuw te zoeken per service opleverde',
        'kind' => ':kind, op :preset',
        'takes' => 'Kost :size om opnieuw op te halen',
        'takes_unknown' => 'Wat het kost kon niet worden uitgerekend: :why',
        'nothing' => 'De stack noemt niets om te verbeteren.',
        'agree' => 'Verbeter wat er is',
    ],

    // Wat er werd van het vragen aan een service, om opnieuw te zoeken of om
    // een formaat voor muziek over te nemen.
    'asked' => [
        'nothing-asked' => 'Er is niets aan de service gevraagd',
        'started' => 'De service stemde in en is ermee bezig',
        'not-started' => 'De service was nog niet klaar met opstarten, dus er is niets gevraagd',
        'failed' => 'De service weigerde, of was niet te bereiken',
    ],
];
