<?php

declare(strict_types=1);

return [
    'title' => 'Afspeelstatistieken',
    'hosted' => 'Deze machine draait de recorder',
    'not_hosted' => 'Deze machine draait de recorder nog niet, dus er wordt niets nieuws gehoord',
    'state' => [
        'unconfigured' => 'Niet ingesteld: geen mediaserver meldt wat erop wordt afgespeeld',
        'verifying' => 'Nog niet bewezen: het bewijs hield nog niet stand',
        'ingesting' => 'Neemt op: wat wordt afgespeeld wordt vastgelegd en teruggelezen',
        'backfilled' => 'Compleet: het aanvullen bereikte het nieuwste afspelen dat de server meldt',
        'forward-only' => 'Neemt op vanaf nu: de server houdt geen eerder afspelen bij',
        'degraded' => 'Verminderd: de mediaserver antwoordt niet',
    ],
    'stale' => 'Dit zijn de laatst bekende cijfers: de mediaserver antwoordt niet',
    'last_heard' => 'Laatst gehoord :ago',
    'never_heard' => 'Er is nog niets gehoord',
    'names_nobody' => 'Dit zijn totalen voor het hele huis. Ze noemen geen lid en geen titel: wat één lid keek, is alleen van hen.',
    'reporting' => [
        'kept' => 'De mediaserver houdt eerder afspelen bij',
        'not-kept' => 'De mediaserver houdt geen eerder afspelen bij, dus niets ouder dan de eerste keer dat de recorder luisterde wordt bewaard',
        'unasked' => 'De mediaserver is nog niet gevraagd of hij eerder afspelen bijhoudt',
    ],
    'backfill' => [
        'title' => 'Aanvullen',
        'horizon' => 'Wat de server bijhoudt begint :ago',
        'done' => 'Het aanvullen is klaar',
        'asked' => 'Om aanvullen is gevraagd en het loopt nog',
        'not_asked' => 'Er is niet om aanvullen gevraagd: de geschiedenis begint waar de recorder voor het eerst luisterde',
        'reached' => 'Aangevuld tot :ago',
    ],
    'days' => [
        'title' => 'Bewaarde dagen',
        'kept_for' => 'Er worden tot :days dagen bewaard.',
        'none' => 'Er is nog geen dag vastgelegd',
        'plays' => '{0} niets afgespeeld|{1} één keer afgespeeld|[2,*] :count keer afgespeeld',
        'minutes' => '{0} minder dan een minuut gekeken|{1} een minuut gekeken|[2,*] :count minuten gekeken',
    ],
    'now' => [
        'running' => 'Vraagt het de mediaserver',
        'no_outcome' => 'Het eindigde zonder iets te tonen',
        'refused' => 'De stack weigerde het',
        'backfill' => 'Eerdere afspeelbeurten aanvullen',
        'backfill_reads_the_server' => 'Aanvullen leest wat de mediaserver meldt dat is afgespeeld voordat de recorder luisterde. Het verandert niets op de server.',
        'prove' => 'Het bewijs draaien',
        'the_proof_reads_one_play_back' => 'Het bewijs leest het laatst vastgelegde afspelen terug bij de mediaserver.',
    ],
    'settings' => [
        'title' => 'Geschiedenis en bewaren',
        'member_history' => 'Of de eigen kijkgeschiedenis van elk lid wordt bijgehouden, en hoeveel dagen afspeelstatistieken worden bewaard.',
        'while_off' => 'Zolang de kijkgeschiedenis van leden uit staat, wordt van geen enkel lid geschiedenis bijgehouden of getoond, ook niet aan henzelf. Uitzetten vergeet ook de geschiedenis die tot nu toe van elk lid is bijgehouden, voorgoed; de totalen voor het hele huis blijven.',
        'none' => 'De stack noemt geen van beide instellingen',
    ],
];
