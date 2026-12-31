<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * The paths this app does not read on an envelope named `M` to `S`, and why.
 *
 * `PluginsEnvelope` has a class of its own, {@see UnreadOnThePluginsEnvelope}.
 *
 * Part of {@see WhatThisAppDoesNotRead::rows()}.
 */
final readonly class UnreadOnEnvelopesMToS
{
    /** @var list<array{path: string, because: string}> */
    public const array ROWS = [
        [
            'path' => 'NewsItemsEnvelope.requests[].asked',
            'because' => 'When a request in the news was asked for. The news lists requests in the core\'s order, newest asked first, and no requirement asks a row to say when (`N1-R17`).',
        ],
        [
            'path' => 'NewsItemsEnvelope.requests[].kind',
            'because' => 'The kind of title a request in the news asks for. The news names a request by its title and who asked, and no requirement asks it to say the kind (`N1-R17`); the household\'s list says it.',
        ],
        [
            'path' => 'NewsItemsEnvelope.requests[].unit',
            'because' => 'What an ask for music or books in the news asks for, for `NewsItemsEnvelope.requests[].kind`\'s reason.',
        ],
        [
            'path' => 'NotifyEnvelope.rehearsed',
            'because' => 'Whether the answer was a rehearsal. Where alerts go is only read, never rehearsed, so every answer the app reads is the machine as it stands.',
        ],
        [
            'path' => 'NotifyMineEnvelope.rehearsed',
            'because' => 'Whether the answer was a rehearsal. The app sends no rehearsal of a member\'s choice of how they are told, so every answer it reads is one carried out.',
        ],
        [
            'path' => 'MusicEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'PlayingEnvelope.member',
            'because' => 'The member a report was narrowed to, which is empty for the operator\'s whole-household report and never asked for: the operator sees every session, and no screen narrows it.',
        ],
        [
            'path' => 'PlayingEnvelope.sessions[].medium',
            'because' => 'What kind of thing a session plays. An episode is told apart by its series, which is read and drawn; `N2-R28` asks for the title or the series, season and episode, and no requirement asks for the kind beside them.',
        ],
        [
            'path' => 'PlayingEnvelope.sessions[].member_id',
            'because' => 'The media server\'s identifier for the member watching. `N2-R28` asks for the member, and the name beside it is what the operator recognises; nothing opens a member from this screen.',
        ],
        [
            'path' => 'PushEndpointEnvelope.host',
            'because' => 'The push service the stack reaches this phone through. The phone confirms the registration by the `fingerprint` of the address it sent, the switch names the distributor by what it is called (`N4-R29`), and no requirement asks a screen to name the host.',
        ],
        [
            'path' => 'PushEndpointEnvelope.note',
            'because' => 'What waking costs where an endpoint is reached through a push service a browser vendor runs (`ARCH-R504`). This phone wakes through the distributor the switch names (`N4-R29`), and no requirement asks it to show the note (`N1-R17`).',
        ],
        [
            'path' => 'PushEndpointEnvelope.registered',
            'because' => 'When the stack registered the endpoint. The switch says whether the stack wakes this phone (`N4-R26`), and no requirement asks when it began to.',
        ],
        [
            'path' => 'PushEndpointEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'PushEndpointsEnvelope.endpoints',
            'because' => 'Every phone the stack wakes, after one was removed. This phone removes only its own endpoint, read back by name from `removed`, and no requirement asks it to list another phone\'s.',
        ],
        [
            'path' => 'PushEndpointsEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'RanEnvelope.due',
            'because' => 'Whether a time fell due or a run was asked for at once. This app asks only at once, where it always holds; whether anything ran is read off `ran` and `held` (`N2-R41`).',
        ],
        [
            'path' => 'RanEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'RanEnvelope.service',
            'because' => 'The service the run was of, which is the one this app just asked to run and names from the schedule it read.',
        ],
        [
            'path' => 'RanEnvelope.skipped',
            'because' => 'The times that fell due while this run went. The schedule is read again once the stack answers, and it carries each service\'s count (`N2-R39`).',
        ],
        [
            'path' => 'RemovalEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'RenewedEnvelope.member',
            'because' => 'Whose grant was renewed, which is the member signed in: the core answered the session that spoke.',
        ],
        [
            'path' => 'RenewedEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'RepairEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'ReplacementEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'ResetEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'RestoreEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'SettingsEnvelope.unvetted',
            'because' => WhatThisAppDoesNotRead::THE_OPERATORS_OVERLAY,
        ],
        [
            'path' => 'SettingsEnvelope.settings[].environment',
            'because' => 'The environment file\'s key a setting is held under. A setting is listed and changed by its name, with each service and the variable it reads it into (`N25-R12`); where the stack writes it is the stack\'s.',
        ],
        [
            'path' => 'SpaceEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'StopSeedingEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'SubstitutionEnvelope.rehearsed',
            'because' => 'Whether a choice of filler was rehearsed. lemonfiber answers a choice\'s reading as the reading itself, with this `false` whether or not `dry_run` was sent; whether anything was written is `applied`, which is read.',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.setting',
            'because' => 'The setting a choice of filler is recorded under, in lemonfiber\'s own spelling of it. The screen says the same thing in the operator\'s terms, from the capability and the service that would answer it.',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.leaves_behind[].kind',
            'because' => 'The stable id of a kind of thing that stays behind. `N5-R14` asks for each in the stack\'s words, which `said` carries; the id tells kinds apart for a machine, not for an operator.',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.leaves_unfilled[].native',
            'because' => 'As `WiringEnvelope.unfilled[].native`: a capability the substitution leaves unanswered is drawn as lost, which it is, and no requirement asks which upstream API its ask talks in.',
        ],
        [
            'path' => 'SubstitutionEnvelope.unvetted',
            'because' => WhatThisAppDoesNotRead::THE_OPERATORS_OVERLAY,
        ],
        [
            'path' => 'StoredEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'PartWayEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'PartWayEnvelope.id',
            'because' => 'The member it was read for, by the media server\'s id, echoed back, for `HeldEnvelope.member`\'s reason: the app named the member in the request.',
        ],
        [
            'path' => 'PartWayEnvelope.member',
            'because' => 'The member it was read for, by name, echoed back, for `HeldEnvelope.member`\'s reason.',
        ],
        [
            'path' => 'PartWayEnvelope.available',
            'because' => 'Whether the library could be reached when it was read. Home reads that off the shelf, '
                . 'asked beside this, and says it there once; a row of what the member was part-way through '
                . 'that the library could not answer has nothing in it, and a row with nothing in it is not drawn.',
        ],
        [
            'path' => 'PartWayEnvelope.findings',
            'because' => 'What the core found while reading it, for `PartWayEnvelope.available`\'s reason: the '
                . 'shelf\'s own findings are what Home says.',
        ],
        [
            'path' => 'PartWayEnvelope.part_way[].poster',
            'because' => 'Where its poster is served at the door, for `HeldEnvelope.holdings[].poster`\'s reason.',
        ],
        [
            'path' => 'PartWayEnvelope.part_way[].backdrop',
            'because' => 'Where its backdrop is served at the door, for `HeldEnvelope.holdings[].poster`\'s reason.',
        ],
        [
            'path' => 'PartWayEnvelope.part_way[].unlocated.code',
            'because' => 'The code that names why an item has no location, for `HeldEnvelope.findings[].code`\'s reason.',
        ],
        [
            'path' => 'PartWayEnvelope.part_way[].unlocated.remedy',
            'because' => 'What to do about an item having no location, for `HeldEnvelope.findings[].remedy`\'s reason.',
        ],
        [
            'path' => 'PairingEnvelope.material.stack',
            'because' => 'The stack\'s own identifier, carried inside the pairing line for the other phone to know this stack by. Nothing on the screen that makes the code names it, and no requirement asks it to.',
        ],
        [
            'path' => 'PairingEnvelope.until',
            'because' => 'When the code stops being good, written as a date and a time in UTC. The screen says the same moment, `material.expires`, as the clock on the phone holding it reads, which is the time somebody pairing a phone is looking at.',
        ],
        [
            'path' => 'RestoreEnvelope.would.manifest.scope.trees[].archive_path',
            'because' => 'Where each tree of an existing setup sits inside the archive, for `BackupEnvelope.scope.trees[].archive_path`\'s reason.',
        ],
        [
            'path' => 'RestoreEnvelope.done.scope.trees[].archive_path',
            'because' => 'Where each tree of an existing setup sits inside the archive, for `BackupEnvelope.scope.trees[].archive_path`\'s reason.',
        ],
        [
            'path' => 'RestoreEnvelope.would.manifest.members[].archive_path',
            'because' => 'Where each thing a copy holds sits inside the archive. What it is called is read and listed as what putting it back would overwrite; the place inside the file is the archive\'s own layout.',
        ],
        [
            'path' => 'RestoreEnvelope.would.manifest.data_root',
            'because' => 'The data root the copy was taken against. Where that differs from this machine\'s, the stack says so in `relocation`, which is read and drawn before the yes; where it does not, the data goes back where it was, which the screen says.',
        ],
        [
            'path' => 'RestoreEnvelope.would.manifest.schema',
            'because' => 'The archive format. Whether this machine can read it is the stack\'s decision, and one it cannot is refused before anything is listed, so a listing that arrives is one it can restore.',
        ],
        [
            'path' => 'RestoreEnvelope.would.manifest.sensitive',
            'because' => 'Whether the copy carries credentials, as its own account of itself records it. The copy\'s report says so when it is taken, and every capture the stack takes carries them; `N6` asks nothing of a restore\'s listing about it.',
        ],
        [
            'path' => 'QualityEnvelope.overwritten',
            'because' => 'The hand-edited configuration a re-assert replaced, or a rehearsed one would, with the '
                . 'diff. Carried only where the preset was put back over a hand-edit, and this app does not '
                . 'offer that: `N24-R5` shows a hand-edit as respected and keeps the re-assert off this surface, '
                . 'so no answer it asks for carries one.',
        ],
        [
            'path' => 'PreviewEnvelope.restarts',
            'because' => 'Each running service of another part a start would stop and start again, which a start answers '
                . 'with at the top of `lifecycle`, for `PreviewEnvelope.installing`\'s reason.',
        ],
        [
            'path' => 'PreviewEnvelope.installing',
            'because' => 'Each part this build would install, offered before a start writes anything. A start '
                . 'answers with the same parts at the top of `lifecycle`, under `installing` and `offer`, '
                . 'and that is where the app reads them and asks for the yes.',
        ],
        [
            'path' => 'PreviewEnvelope.offer',
            'because' => 'The offer that takes the parts this build would install, for `PreviewEnvelope.installing`\'s reason.',
        ],
        [
            'path' => 'PreviewEnvelope.dropped',
            'because' => 'The profiles a start would leave out, each with what it would need. `filtered` '
                . 'says the same service by service, which is what an operator knows the stack by, and it '
                . 'is what the rehearsal reads.',
        ],
        [
            'path' => 'PreviewEnvelope.filtered[].profile',
            'because' => 'Which profile a service left out belongs to. The service is named, with what it '
                . 'would need; its profile is the stack\'s grouping of it and nothing an operator starts.',
        ],
        [
            'path' => 'StatusEnvelope.filtered[].profile',
            'because' => 'Which profile a service the running forms left out belongs to, for the reason '
                . 'the same field on the rehearsal is not read.',
        ],
        [
            'path' => 'PreviewEnvelope.forms',
            'because' => 'The forms the rehearsal was asked about, repeated back. The screen asked about one '
                . 'form and draws the rehearsal under that form\'s own name, so the echo says nothing the '
                . 'screen does not already hold.',
        ],
        [
            'path' => 'PreviewEnvelope.vanished',
            'because' => 'Each installed plugin naming a form this stack no longer declares, with those forms. It changes nothing this start does: what the form would start is in `services` and what it would leave out in `filtered` (`N18-R4`), and no requirement asks for the form names a plugin\'s manifest holds.',
        ],
        [
            'path' => 'PreviewEnvelope.profiles',
            'because' => 'The profiles a start would bring up. `N18-R4` asks for what would start and what '
                . 'would be left out, with the reason for each; the services are what would start, and a '
                . 'profile is the stack\'s grouping of them rather than something an operator starts.',
        ],
        [
            'path' => 'StatusEnvelope.forms',
            'because' => 'The forms this reading was asked about, which is not the forms the stack declares. '
                . '`/api/status` asks about none, so on the one reading of it this app makes the field is '
                . 'always empty — read as the stack\'s forms, it drew no form control against a real stack. '
                . 'The forms are read from `FormsEnvelope.forms`, the one answer that lists them.',
        ],
        [
            'path' => 'StatusEnvelope.low[].at',
            'because' => 'As `SpaceEnvelope.volumes[].at`: a low disk is named by where it is mounted, which `N2-R56` asks for.',
        ],
        [
            'path' => 'StatusEnvelope.nonconforming',
            'because' => 'Each capability a plugin is asked nothing of. The plugins screen draws the same list off `PluginsEnvelope.nonconforming`, beside the proof that clears it, and no `N` requirement asks for it on what the stack runs (`N1-R17`).',
        ],
        [
            'path' => 'StatusEnvelope.disturbs.stopping_after_downloads',
            'because' => 'What stopping after the downloads finish would take away. `N2-R7` offers start, stop '
                . 'and restart, so this app has no verb this bound belongs to — and `N2-R8` states the bound on '
                . 'a disruptive action the operator is about to confirm, not on every verb the stack has.',
        ],
        [
            'path' => 'StatusEnvelope.marked[].proofs[].came_to.declared[].constraint',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].constraint`: a proof a mark on a service names is read for what it came to by the reader of a proof an install asks.',
        ],
        [
            'path' => 'StatusEnvelope.marked[].proofs[].came_to.declared[].fixture',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].fixture`: a proof a mark on a service names is read for what it came to by the reader of a proof an install asks.',
        ],
        [
            'path' => 'StatusEnvelope.marked[].proofs[].came_to.declared[].held',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].held`: a proof a mark on a service names is read for what it came to by the reader of a proof an install asks.',
        ],
        [
            'path' => 'StatusEnvelope.marked[].proofs[].came_to.declared[].place',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].place`: a proof a mark on a service names is read for what it came to by the reader of a proof an install asks.',
        ],
        [
            'path' => 'StatusEnvelope.disturbs.switching',
            'because' => 'What switching would take away, read off the status. A switch is offered by its own '
                . 'rehearsal, which names each service it would stop, start and keep (`N18-R11`); this bound '
                . 'beside it would be a second statement of the same cost, able to disagree with the first.',
        ],
        [
            'path' => 'StatusEnvelope.services[].profile',
            'because' => 'The compose profile a service belongs to. Profiles are how the stack assembles a '
                . 'form, and `B1` keeps them from the operator: they are not selectable (`B1-R8`), and the '
                . 'one place `N18` shows them is a form\'s preview before it is started (`N18-R4`), which '
                . 'is the `preview` reading rather than this field.',
        ],
        [
            'path' => 'StatusEnvelope.services[].describes',
            'because' => 'What a service is for, in the stack\'s words. Genuinely operator-facing — somebody '
                . 'reading a list of nineteen names would be better off knowing which is the one that fetches '
                . 'series — and no requirement in `N1` to `N4` asks for it. Raise it against the spec before '
                . 'reading it, which is `N1-R17`.',
        ],
        [
            'path' => 'RepairEnvelope.beyond',
            'because' => 'Remedies for checks this repair did not attempt. `N2-R4` offers the repair the core '
                . 'offers for the finding in hand; a list of other checks belongs to a screen about the whole '
                . 'run, and no requirement asks for one.',
        ],
        [
            'path' => 'RepairEnvelope.acted',
            'because' => 'What became of a repair is read from its outcome, which says what happened rather '
                . 'than whether anything did. A boolean beside it is a second answer to one question, and '
                . '`N2-R4` has the app state what a repair did in the words the core produced.',
        ],
        [
            'path' => 'SelfUpdateEnvelope.asked',
            'because' => 'The version an operator asked to move to. This app asks about the running copy and names '
                . 'no version, since it moves nothing (`N14-R6`), so every reading it asks for leaves this empty.',
        ],
        [
            'path' => 'SelfUpdateEnvelope.at',
            'because' => 'Where the running binary is on the machine, which tells apart several copies on one search '
                . 'path. That is a question asked at the machine, where the command is run; the screen names the '
                . 'version running and how it was installed (`N14-R1`), and a path adds nothing a phone can act on.',
        ],
        [
            'path' => 'SelfUpdateEnvelope.changed',
            'because' => 'The newest release\'s notes as its release page words them, in markdown. About names the '
                . 'newer version and what updating to it brings (`N14-R5`); the running release\'s notes are drawn '
                . 'grouped on the versions screen from the `changelog` block (`N14-R4`, `N14-R7`). Drawn here, this '
                . 'text arrived as one unparsed run of markdown, longer than the screen could scroll past.',
        ],
        [
            'path' => 'SelfUpdateEnvelope.configuration',
            'because' => 'Whether a named version can read this machine\'s configuration. It is filled only where a '
                . 'version was asked for, and this app asks for none.',
        ],
        [
            'path' => 'SelfUpdateEnvelope.replaceable',
            'because' => 'Whether the process answering can write where the binary sits. That describes the account '
                . 'the stack runs as, not the one an operator types the command in, so it cannot say whether the '
                . 'command shown will work for them; the command itself, or why there is none, is what `N14-R2` asks for.',
        ],
        [
            'path' => 'SpaceEnvelope.reclaimable[].category.name',
            'because' => 'A tree\'s name, on a line of what could be got back. A tree is got back only by losing content, so it is never on offer as costing nothing (`N30-R4`), and the account above already names it.',
        ],
        [
            'path' => 'SpaceEnvelope.reclaimable[].tally.shared',
            'because' => 'How many of a category\'s names point at a file already counted. Giving a category back is agreed to by its size and how many files it holds (`N30-R12`); the count of shared names answers neither.',
        ],
        [
            'path' => 'SpaceEnvelope.reclaimed.left[].at',
            'because' => 'Where an item left behind sits. What came back is said with each item left behind and the stack\'s reason, and never a path (`N30-R12`, `N12-R6`).',
        ],
        [
            'path' => 'SpaceEnvelope.reclaimed.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'SpaceEnvelope.outsized',
            'because' => 'Single files far out of line with the rest, named by path. `N12-R6` has the room shown by '
                . 'the categories the contract gives and never as a file listing, and a list of paths is one.',
        ],
        [
            'path' => 'SpaceEnvelope.interrupted',
            'because' => 'Imports that stopped part-way, with what is on disk for each. A stall is `N8`\'s, and the '
                . '`stuck` envelope is where this app reads what did not come in; `N12` asks nothing about it.',
        ],
        [
            'path' => 'SpaceEnvelope.volumes[].at',
            'because' => 'The path the stack measured. The screen names a volume by where it is mounted, which is '
                . 'what its limit and every figure beside it belong to.',
        ],
        [
            'path' => 'SpaceEnvelope.consumption[].tally.files',
            'because' => 'How many names a line counted. The line answers where the room went in bytes, and a count '
                . 'of names beside it answers nothing `N12` asks.',
        ],
        [
            'path' => 'SpaceEnvelope.consumption[].tally.shared',
            'because' => 'How many of those names point at a file already counted. What sharing saves is shown as '
                . 'the difference between what a line occupies and what it would take with nothing shared, which '
                . 'is the figure an operator can weigh; the count of names is not.',
        ],
        [
            'path' => 'MigrationEnvelope.linking.links',
            'because' => 'Whether imports can be hardlinks across the existing layout. It is false whenever '
                . '`linking` is sent at all, because a layout that links is not reported, so the presence of '
                . '`linking` already carries the whole answer and this flag could only repeat it.',
        ],
        [
            'path' => 'MigrationEnvelope.linking.forced',
            'because' => 'Whether lemonfiber would carry the remedy out itself. It is always false: the '
                . 'layout and the library in it are the operator\'s. `N7-R13` draws the remedy as words with '
                . 'no act beside them, which is what this flag being false asks, so reading it would change '
                . 'nothing drawn.',
        ],
        [
            'path' => 'MigrationEnvelope.carrying[].existing',
            'because' => 'The version of a service standing here now. Adopting is asked about as an act of its '
                . 'own, and its answer carries the same versions for every service it would open, in '
                . '`AdoptionEnvelope.upgrades[]`, which is read and drawn before the yes (`N7-R4`). The '
                . 'survey reads the service, what adopting it means, whether a copy is wanted first and '
                . 'whether adopting is refused, and draws none of them: choosing a mode is where they are said.',
        ],
        [
            'path' => 'MigrationEnvelope.carrying[].ours',
            'because' => 'The version lemonfiber pins for that service. Read with `existing`, for its reason.',
        ],
        [
            'path' => 'MigrationEnvelope.carrying[].verdict',
            'because' => 'Which of the two versions is the later, in one word. Read with `existing`, for its '
                . 'reason.',
        ],
        [
            'path' => 'SeedEnvelope.wirings[].state.service',
            'because' => 'The service restarted to take a wiring up. The wiring is drawn as restarted beside the service it belongs to; no requirement asks for the service that was restarted apart from it (`N1-R17`).',
        ],
        [
            'path' => 'SettingsEnvelope.change.proved[].came_to.declared[].constraint',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].constraint`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'SettingsEnvelope.change.proved[].came_to.declared[].fixture',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].fixture`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'SettingsEnvelope.change.proved[].came_to.declared[].held',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].held`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'SettingsEnvelope.change.proved[].came_to.declared[].place',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].place`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'SettingsEnvelope.entered.proved[].came_to.declared[].constraint',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].constraint`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'SettingsEnvelope.entered.proved[].came_to.declared[].fixture',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].fixture`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'SettingsEnvelope.entered.proved[].came_to.declared[].held',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].held`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'SettingsEnvelope.entered.proved[].came_to.declared[].place',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].place`: a proof owed a service an act started is read by the reader of a proof an install asks.',
        ],
        [
            'path' => 'SettingsEnvelope.change.deferred',
            'because' => 'Each service held back that a setting change releases while no running form holds it, which the next start of a form holding it starts. `N25-R44` asks what the act came to for each service it started, which is read; a service it releases and does not start is not one, and no `N` requirement asks for it (`N1-R17`).',
        ],
        [
            'path' => 'SettingsEnvelope.entered.deferred',
            'because' => 'As `SettingsEnvelope.change.deferred`, for a secret entered: `N25-R44` asks for each service the act started, and a service it releases and does not start is not one (`N1-R17`).',
        ],
        [
            'path' => 'SettingsEnvelope.settings[].readers[].met',
            'because' => 'Whether the settings a service writes a setting under hold what it needs now. A setting\'s choices are drawn with each value\'s needs (`N25-R27`), and a service held back is drawn with what it waits for (`N25-R29`); no requirement asks for the variable\'s own condition beside them (`N1-R17`).',
        ],
        [
            'path' => 'SettingsEnvelope.settings[].readers[].needs',
            'because' => 'The values of other settings under which a service reads a setting into its variable, for `SettingsEnvelope.settings[].readers[].met`\'s reason.',
        ],
        [
            'path' => 'SettingsEnvelope.secrets[].readers[].met',
            'because' => 'As `SettingsEnvelope.settings[].readers[].met`: a secret is never entered from the phone (`N25-R13`), and a service waiting on one is drawn with it (`N25-R29`).',
        ],
        [
            'path' => 'SettingsEnvelope.secrets[].readers[].needs',
            'because' => 'As `SettingsEnvelope.settings[].readers[].needs`, for a secret.',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.starts',
            'because' => 'The parts a choice of filler would start. The choice is drawn as the capability, the service that would answer it and what it would leave unanswered; no `N` requirement asks it to name each part it starts (`N1-R17`).',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.stops',
            'because' => 'The parts a choice of filler would take out of its form, for `SubstitutionEnvelope.substitution.starts`\'s reason.',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.starts_called',
            'because' => 'What people call the parts a choice of filler would start, for `SubstitutionEnvelope.substitution.starts`\'s reason.',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.stops_called',
            'because' => 'What people call the parts a choice of filler would stop, for `SubstitutionEnvelope.substitution.starts`\'s reason.',
        ],
        [
            'path' => 'SubstitutionEnvelope.created_again',
            'because' => 'Each stopped part a choice of filler starts whose container is created again first, for `LifecycleEnvelope.created_again`\'s reason. A part it could not start is read off `SubstitutionEnvelope.unran`.',
        ],
        [
            'path' => 'SubstitutionEnvelope.watched',
            'because' => 'What is said of each monitor the outside watcher lost to the choice, or why it kept one back, for `LifecycleEnvelope.watched`\'s reason.',
        ],
        [
            'path' => 'ResetEnvelope.watched',
            'because' => 'What is said of each monitor the outside watcher lost to the reset, for `LifecycleEnvelope.watched`\'s reason.',
        ],
        [
            'path' => 'SettingsEnvelope.watched',
            'because' => 'What is said of each monitor the outside watcher lost to a changed setting, for `LifecycleEnvelope.watched`\'s reason.',
        ],
        [
            'path' => 'SubtitleFlagEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'SubtitleFlagEnvelope.id',
            'because' => 'The film or episode flagged, by the id the shelf lists it under, echoed back: the app named it in the request.',
        ],
        [
            'path' => 'SubtitleFlagEnvelope.language',
            'because' => 'The language flagged in, echoed back: the app named it in the request, and says the answer in the language it sent.',
        ],
        [
            'path' => 'SeedEnvelope.wirings[].state.path',
            'because' => 'The file a wiring\'s state names on the machine. The wiring is drawn by what it is and where it stands; the path is on a machine the operator has no filesystem in front of.',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.leaves_unfilled[].files',
            'because' => 'As `WiringEnvelope.unfilled[].files`: a capability the substitution leaves unanswered is drawn as lost, which it is, and no requirement asks which medium its ask files.',
        ],
        [
            'path' => 'SubstitutionEnvelope.substitution.leaves_unfilled[].media_types',
            'because' => 'As `WiringEnvelope.unfilled[].media_types`: a capability the substitution leaves unanswered is drawn as lost, which it is, and no requirement asks which media its ask names.',
        ],
        [
            'path' => 'RestoreEnvelope.data_location',
            'because' => 'The data location the settings put back name, and whether it is there. `N2-R52` asks the app to show what is left to do after a restore, and no reader takes it up yet.',
        ],
        [
            'path' => 'SettingsEnvelope.settings[].note',
            'because' => 'What the value recorded has its readers do, where the stack finds that worth saying. The value and the services that read it are drawn, and no `N` requirement asks for this beside them (`N1-R17`).',
        ],
        [
            'path' => 'StoredEnvelope.only_backups.alone',
            'because' => 'Whether the backups are all that is left. Where they are, `StoredEnvelope.only_backups` carries them, which is read.',
        ],
        [
            'path' => 'StoredEnvelope.only_backups.marked',
            'because' => 'Each archive a new install leaves when it prunes its own. No `N` requirement asks the app to name them (`N1-R17`).',
        ],
        [
            'path' => 'StoredEnvelope.only_backups.newest_made',
            'because' => 'When the newest archive was made. `N13-R22` asks how one is put back, which its path answers, and not when it was made (`N1-R17`).',
        ],
        [
            'path' => 'RemovalEnvelope.own-account',
            'because' => 'The host outside the stack that holds somebody\'s account. What taking them out does there is said among the findings, which are read.',
        ],
        [
            'path' => 'RemovalEnvelope.taken-out',
            'because' => 'What taking somebody out does to their account, as a value, for `RemovalEnvelope.own-account`\'s reason.',
        ],
        [
            'path' => 'SettingsEnvelope.change.proved[].said',
            'because' => 'The last lines a service wrote where asking its proof established nothing. No `N` requirement asks a proof to carry them (`N1-R17`): what a proof came to, with why, is read.',
        ],
        [
            'path' => 'SettingsEnvelope.entered.proved[].said',
            'because' => 'The last lines a service wrote where asking its proof established nothing. No `N` requirement asks a proof to carry them (`N1-R17`): what a proof came to, with why, is read.',
        ],
        [
            'path' => 'StatusEnvelope.marked[].proofs[].said',
            'because' => 'The last lines a service wrote where asking its proof established nothing. No `N` requirement asks a proof to carry them (`N1-R17`): what a proof came to, with why, is read.',
        ],
        [
            'path' => 'SubstitutionEnvelope.restarts',
            'because' => 'The other running services a choice of filler stops and starts again, for `SubstitutionEnvelope.substitution.starts`\'s reason.',
        ],
    ];
}
