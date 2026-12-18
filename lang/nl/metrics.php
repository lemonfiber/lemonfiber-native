<?php

declare(strict_types=1);

return [
    'title' => 'Metrieken',
    'hosted' => 'Deze machine draait de verzamelaar',
    'not_hosted' => 'Deze machine draait de verzamelaar nog niet, dus er wordt niets nieuws verzameld',
    'state' => [
        'unconfigured' => 'Niet ingesteld: geen dienst in deze stack biedt metrieken',
        'healthy' => 'Gezond: elke dienst antwoordde met elke reeks die hij biedt',
        'partial' => 'Deels werkend: een dienst ligt plat of mist een reeks',
        'stale' => 'Verouderd: er is al meer dan twee rondes niets verzameld',
        'unconfigured-store' => 'Niet bewaard: de opslag kan niet worden beschreven, dus niets wat verzameld wordt blijft bewaard',
    ],
    'remedy' => [
        'unconfigured' => 'Een dienst wordt gevolgd zodra zijn definitie zegt waar hij metrieken biedt.',
        'healthy' => 'Er hoeft niets te gebeuren.',
        'partial' => 'De diensten hieronder zeggen welke plat ligt of wat hij mist.',
        'stale' => 'Kijk of de machine die de verzamelaar draait aan staat en of de verzamelaar daar draait.',
        'unconfigured-store' => 'Maak ruimte vrij waar de stack zijn gegevens bewaart, of laat hem daar schrijven, zodat wat verzameld wordt bewaard blijft.',
    ],
    'target' => [
        'up' => 'Antwoordt',
        'down' => 'Plat',
        'unmonitored' => 'Niet gevolgd: hij biedt geen metrieken',
    ],
    'targets' => [
        'title' => 'Diensten',
        'none' => 'Deze stack draait nog geen dienst',
        'last_scrape' => 'Laatst verzameld :ago',
        'never' => 'Nooit verzameld',
        'down_remedy' => 'Kijk of :service draait en antwoordt waar zijn definitie zegt dat hij metrieken biedt.',
        'why' => 'Hij zei: :why',
        'missing' => 'Mist: :series',
        'dropped' => '{1} Eén reeks boven het maximum werd vandaag weggelaten|[2,*] :count reeksen boven het maximum werden vandaag weggelaten',
    ],
    'dashboards' => [
        'title' => 'Dashboards',
        'none' => 'Er is nog geen dashboard uit deze stack gemaakt',
        'empty' => 'Tekent niets: :panels',
        'changed_by_hand' => 'Met de hand gewijzigd of verdwenen sinds het werd geschreven, en zo gelaten. Opnieuw schrijven zet het terug.',
        'drawn_on_the_web' => 'De dashboards worden in de webconsole getekend, niet in deze app. Open er daar een om zijn panelen te zien.',
        'open' => 'Openen in de webconsole',
        'open_named' => ':title openen in de webconsole',
        'would_not_open' => 'Deze telefoon opende het adres niet. Typ het in een browser, of scan de code met een ander apparaat.',
        'no_code' => 'Dit adres kon niet als code worden getekend. Typ het in een browser op het andere apparaat.',
        'scan' => 'Scan de code met een ander apparaat om het daar te openen.',
        'no_address' => 'Er is geen adres om dit dashboard te openen.',
    ],
    'renderer' => [
        'none' => 'Niets tekent de dashboards: installeer een plug-in die metrieken tekent.',
        'draws' => ':plugin tekent de dashboards',
        'not_as_generated' => 'Het houdt deze anders dan gemaakt: :dashboards. Opnieuw schrijven geeft ze het weer.',
    ],
    'now' => [
        'running' => 'De stack wordt gevraagd',
        'no_outcome' => 'Het eindigde zonder iets te laten zien',
        'refused' => 'De stack weigerde het',
        'regenerate' => 'Opnieuw schrijven',
        'regenerating_puts_back' => 'Opnieuw schrijven schrijft de verzamelde diensten en de dashboards uit de definitie van de stack, zet terug wat met de hand is gewijzigd, en geeft de dashboards aan wat ze tekent.',
        'prove' => 'Bewijs draaien',
        'the_proof_checks' => 'Het bewijs controleert of elke dienst antwoordt met elke reeks die hij biedt, of elk paneel iets tekent, en of wat de dashboards tekent ze houdt zoals gemaakt. Het verandert niets aan de diensten.',
    ],
    'store' => [
        'title' => 'Opslag',
        'kept_for' => 'Tot :days dagen worden bewaard.',
        'holds' => 'Hij bevat :figure :unit.',
        'projected' => 'In het tempo van de afgelopen week zal hij :figure :unit bevatten.',
    ],
];
