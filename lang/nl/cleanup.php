<?php

declare(strict_types=1);

return [
    'title' => 'Bibliotheek opruimen',
    'idle_days' => '{1} Een titel die een dag door niemand is afgespeeld, wordt een kandidaat|[0,*] Een titel die :count dagen door niemand is afgespeeld, wordt een kandidaat',
    'refused' => 'Het laatst gevraagde plan werd geweigerd',
    'names_nobody' => 'Het bewijs is wat het huishouden afspeelde, zoals de stack het telt. Het noemt niemand.',
    'state' => [
        'unconfigured' => 'Niet ingesteld: geen mediaserver meldt wat er wordt afgespeeld, of geen curator beheert films of series',
        'idle' => 'Rustig: er wacht geen plan op bevestiging',
        'dry-run' => 'Geoefend: er is een plan gemaakt en niets verwijderd',
        'awaiting-confirmation' => 'Er wacht een plan op je bevestiging',
        'cleaning' => 'De bestanden van het bevestigde plan worden verwijderd',
        'degraded' => 'Verminderd: wat er werd afgespeeld, wat er werd gevraagd of wat de curators hebben kon niet worden gelezen, dus er wordt niets gekozen',
        'held' => 'Aangehouden: plannen worden gemaakt en geen ervan wordt uitgevoerd',
    ],
    'kind' => [
        'movies' => 'Film',
        'tv' => 'Serie',
    ],
    'rule' => [
        'played-and-idle' => 'Gekozen omdat het is afgespeeld, niemand het sindsdien heeft afgespeeld, er geen verzoek voor openstaat en niemand die erom vroeg het onafgemaakt liet',
    ],
    'came_to' => [
        'removed' => 'Verwijderd',
        'kept' => 'Bewaard',
        'already-gone' => 'Was al weg',
    ],
    'plan' => [
        'title' => 'Het plan',
        'none' => 'Er is geen plan gemaakt.',
        'nothing_matches' => 'Het laatste plan vond niets om te verwijderen.',
        'drawn' => 'Gemaakt :ago',
        'reclaims' => '{1} Eén bestand, dat :figure :unit vrijmaakt|[2,*] :count bestanden, die :figure :unit vrijmaken',
    ],
    'candidate' => [
        'size' => ':figure :unit',
        'evidence' => 'Laatst afgespeeld :ago · :finished',
        'none' => 'Geen bestand van deze titel is gekozen.',
        'finished' => '{0} nooit afgemaakt|{1} één keer afgemaakt|[2,*] :count keer afgemaakt',
    ],
    'applied' => [
        'title' => 'Laatste opruiming',
        'when' => 'Liep :ago',
        'none' => 'Er is nog niets verwijderd.',
        'why' => 'Waarom: :why',
    ],
    'confirm' => [
        'removes' => '{1} Eén bestand verwijderen en :figure :unit vrijmaken?|[2,*] :count bestanden verwijderen en :figure :unit vrijmaken?',
        'only_this_plan' => 'Dit geldt voor het getoonde plan en geen ander. Een opnieuw gemaakt plan bevestig je opnieuw.',
        'what_stays' => 'Elke titel blijft in de lijst en wordt niet meer gezocht, en elk verzoek ervoor blijft beantwoord.',
        'remove' => 'Verwijderen',
        'keep' => 'Bewaren',
    ],
    'now' => [
        'running' => 'Aan de stack gevraagd',
        'no_outcome' => 'De stack zei niet wat ervan kwam',
        'refused' => 'De stack weigerde',
        'held' => 'Opruimen is aangehouden, dus er wordt geen plan uitgevoerd.',
        'review' => 'Bekijken en verwijderen',
        'a_plan_removes_nothing' => 'Een plan noemt elke kandidaat en verwijdert niets.',
        'plan' => 'Plan maken',
        'the_proof_reads_the_sources' => 'Het bewijs leest wat er werd afgespeeld, wat er werd gevraagd en wat de curators hebben, en verwijdert niets.',
        'prove' => 'Bewijzen',
    ],
];
