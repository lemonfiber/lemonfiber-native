<?php

declare(strict_types=1);

return [
    'title' => 'Cross-seeden',
    'tool' => 'Gedraaid door :tool',
    'state' => [
        'unproven' => 'Nog niet bewezen: het bewijs hield nog niet stand',
        'ready' => 'Klaar: bewezen, verder niets te melden',
        'searching' => 'Zoekt: er loopt een ronde',
        'seeding' => 'Seedt: de laatste ronde voegde een match toe, vanaf de bestanden op schijf',
        'degraded' => 'Verminderd: een indexer faalde in de laatste ronde',
        'no-match' => 'Geen match: de laatste ronde voegde niets toe',
    ],
    'client' => [
        'taken' => 'De torrentclient aanvaardt de inloggegevens van het hulpmiddel',
        'halted' => 'Toevoegen staat stil: de torrentclient weigert de inloggegevens van het hulpmiddel',
    ],
    'indexers' => 'Indexers',
    'no_indexers' => 'Het hulpmiddel noemt geen indexer',
    'credential' => [
        'taken' => 'Aanvaardt de inloggegevens van het hulpmiddel',
        'refused' => ':name weigert de inloggegevens van het hulpmiddel',
    ],
    'pass' => [
        'title' => 'Laatste ronde',
        'none' => 'Er is nog geen ronde gedraaid',
        'dry_run' => 'Een proefronde: er is niets toegevoegd',
        'adding' => 'Een ronde die toevoegt wat ze vindt',
        'started' => 'Begonnen :ago',
        'ended' => 'Geëindigd :ago',
        'running' => 'Loopt nog',
        'indexer_answered' => 'Beantwoordde elke zoekopdracht',
        'indexer_failed' => ':indexer faalde in deze ronde; de andere gingen door',
    ],
    'decision' => [
        'added' => 'Toegevoegd (:count)',
        'would-add' => 'Zou worden toegevoegd door een ronde die toevoegt',
        'near-miss' => 'Bijna-matches: de indeling verschilt, dus geen matches',
        'partial' => 'Gedeeltelijk: maar een deel van de gegevens komt overeen, dus geen matches',
        'skipped' => 'Overgeslagen',
        'refused' => 'Geweigerd: niet op één bestandssysteem',
    ],
    'link' => [
        'hardlink' => 'Hardlink op :link',
        'symlink' => 'Symlink op :link, omdat een hardlink niet mogelijk was',
    ],
    'match' => [
        'on' => 'Op :tracker. :detail',
        'would-add' => 'Er is niets toegevoegd',
        'near-miss' => ':difference',
        'partial' => 'Mist :missing',
        'skipped' => ':why',
        'refused' => 'Van :source, de koppeling op :link',
        'none' => 'De laatste ronde vond niets',
    ],
    'searched' => [
        'started' => 'Er is een ronde begonnen',
        'busy' => 'Er liep al een ronde, dus er is geen begonnen',
        'unanswered' => 'Het hulpmiddel begon geen ronde',
    ],
    'now' => [
        'look' => 'Alleen kijken',
        'add' => 'Zoeken en toevoegen',
        'prove' => 'Bewijs draaien',
        'searching_has_no_bound' => 'Een ronde vraagt elke indexer. De stack zegt vooraf niet wat dat verstoort of hoe lang, dus hier wordt niets geraden.',
        'adding_reuses_the_files' => 'Een ronde die toevoegt, koppelt elke match aan de bestanden die al op schijf staan. Er wordt niets gedownload of gekopieerd.',
        'the_proof_is_one_search' => 'Het bewijs controleert elke set inloggegevens en zoekt één keer naar een item dat hier al staat.',
        'running' => 'Bewijs draait',
        'no_outcome' => 'De stack zegt niet meer wat ervan kwam',
        'refused' => 'De stack weigerde het',
    ],
];
