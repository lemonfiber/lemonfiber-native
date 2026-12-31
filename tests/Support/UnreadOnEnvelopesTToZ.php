<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * The paths this app does not read on an envelope named `T` to `Z`, and why.
 *
 * Part of {@see WhatThisAppDoesNotRead::rows()}.
 */
final readonly class UnreadOnEnvelopesTToZ
{
    /** @var list<array{path: string, because: string}> */
    public const array ROWS = [
        [
            'path' => 'UninstallEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'UpdateEnvelope.moves[].configured_by',
            'because' => 'As `LifecycleEnvelope.moves[].configured_by`: `N2-R31` asks an update\'s confirmation to name each move\'s service and the plugin that would take its place, which are read, and no `N` requirement asks it to name the adapter that writes the moved service\'s configuration (`N1-R17`).',
        ],
        [
            'path' => 'UpdateEnvelope.moves[].changes[].jump',
            'because' => 'As `LifecycleEnvelope.moves[].changes[].jump`: the versions the step moves between are read, and its size is not asked for (`N1-R17`).',
        ],
        [
            'path' => 'UpdateEnvelope.unvetted',
            'because' => WhatThisAppDoesNotRead::THE_OPERATORS_OVERLAY,
        ],
        [
            'path' => 'UpdateEnvelope.watched',
            'because' => 'What is said of each monitor the outside watcher lost to the update, for `LifecycleEnvelope.watched`\'s reason.',
        ],
        [
            'path' => 'UpdateEnvelope.pulled_into',
            'because' => 'Where the container engine keeps what the run pulled, as measured before the pull, or that it could not be measured. A store too full to pull into refuses the update before anything is pulled, and no requirement asks the app to show the measurement (`N1-R17`).',
        ],
        [
            'path' => 'UpdateEnvelope.held',
            'because' => 'Each service a change moves that the stack holds back, so the run moved none of them: each stays a change the next update offers. No `N` requirement asks what an update came to to name them (`N1-R17`).',
        ],
        [
            'path' => 'UpdateEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'UpgradeEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'WatchEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'WatchedEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.id',
            'because' => 'The identifier, inside a service, of what a removal or a reconfigure is about. What each reversal was against is drawn from `target` and what going back did from `does`; an identifier inside a service names nothing an operator can look up from a phone.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.serial',
            'because' => 'The serial number of the authenticator metadata an import kept. Going back keeps it as it stands, and `does` says so and is drawn; the serial names a file the operator has no copy of on a phone.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.resource',
            'because' => 'The kind of resource, inside a service, a removal or a reconfigure is about. `target` names the service and `does` what going back did, and both are drawn; the resource kind is the instruction the stack carried out with.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.key',
            'because' => 'The setting a restore put back, or the file key a withdrawal took a region out of. `target` and `does` are drawn for every reversal; the key is the instruction the stack carried out with.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.value',
            'because' => 'What a setting was put back to. A value can be a credential, and this app draws no value a reversal carries, which is the line `N6-R7` draws for what the stack holds.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.wrote',
            'because' => 'What lemonfiber had written to a setting, carried so the stack can tell its own work from the operator\'s before it acts, and a value that can be a credential. A setting somebody chose since is reported in `left` with why, which is read.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.path',
            'because' => 'The file a deletion or a withdrawal acted on. `target` names what the change was against and is drawn; the path is on a machine the operator has no filesystem in front of.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.owner',
            'because' => 'Whose region a withdrawal takes out, as the file\'s markers name it: the stack\'s check that the region is its own. A region edited since is reported in `left` with why, which is read.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.written',
            'because' => 'The checksum of the region a withdrawal takes out: the stack\'s check that it is still its own work, and a number that means nothing on a screen.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.current',
            'because' => 'The version a run moved a service to, which a repin checks is still running. The stack carries no repin out: a run carried out reports it in `left` with why, which is read, and a rehearsal names it with `does`, which is drawn.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.name',
            'because' => 'The name of the key a revoke takes away or a reinstatement would make good again. `target` names what the change was against and `does` says a key is revoked or reinstated, and both are drawn; no requirement asks this app to name a key (`N1-R17`).',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.recorded',
            'because' => 'What lemonfiber recorded in a setting of its own store, which a resettle checks is still there before it puts the setting back: the stack\'s check that the work is its own, and a value that can be a credential. A setting changed since is reported in `left` with why, which is read.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.earlier',
            'because' => 'The fingerprint of the secret a rehold puts back. A fingerprint of a secret means nothing on a screen, and this app draws nothing a secret store holds (`N6-R7`).',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.give',
            'because' => 'Whether a regrant gives a grant back or ends the one the change gave. The reversal is drawn by what it does and its target, which `regrant` says, and no requirement asks for the direction apart from it.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.member',
            'because' => 'The member whose device a let-in leaves as it stands. The reversal is drawn by what it does and its target, and no requirement asks for the member apart from it.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.grant',
            'because' => 'The grant a regrant gives back or ends, named by the setting the credential is held under and never by its value. No requirement asks this app to list a plugin\'s grants, so it is drawn by what it does and its target alone.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.plugin',
            'because' => 'The plugin a regrant gives a grant back to or takes one from. The reversal is drawn by what it does and its target, and no requirement asks for the plugin apart from it.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.filed',
            'because' => 'The environment file\'s setting a secret goes back to, where it was moved out of one. `target` names what the change was against and `does` says the secret is put back, and both are drawn; the file\'s setting is the instruction the stack carries out with.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.kept',
            'because' => 'The fingerprint of what lemonfiber kept, which a rehold checks is still there: the stack\'s check that the work is its own. A secret changed since is reported in `left` with why, which is read.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.previous',
            'because' => 'The version a repin would put back, for `UndoEnvelope.reversed[].action.current`\'s reason.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.field',
            'because' => 'The field of a service\'s own resource a reconfigure puts back. `target` names the service and `does` says its own setting went back, and both are drawn; a service that did not answer is reported in `left` with why, which is read.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.from',
            'because' => 'Where a move back puts a service\'s state again. `target` names what the change was against and `does` says its state went back, and both are drawn; the path is on a machine the operator has no filesystem in front of.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.to',
            'because' => 'Where a moved service\'s state is, or where a kept copy of a volume is, for `UndoEnvelope.reversed[].action.from`\'s reason.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.volume',
            'because' => 'The volume a kept copy was taken from. `target` names what the change was against and `does` says the copy is kept and the volume was never changed, and both are drawn; no requirement asks this app to name a volume (`N1-R17`).',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.kind',
            'because' => 'The kind of media a curator files a release it grabs again under. `target` names what the change was against and `does` says the release is grabbed again, and both are drawn; no requirement asks a reversal to name the kind of media (`N1-R17`).',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.title',
            'because' => 'The curator\'s own id for the title a regrab is about. An id inside a service names nothing an operator can look up from a phone, for `UndoEnvelope.reversed[].action.id`\'s reason.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.release',
            'because' => 'The fingerprint of the release a regrab asks for again, the instruction the curator carries out with. A fingerprint means nothing on a screen, and `does` says the release is grabbed again, which is drawn.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.reference',
            'because' => 'The curator\'s own reference for what an unask removes, the instruction the curator carries out with. A reference inside a service names nothing an operator can look up from a phone, for `UndoEnvelope.reversed[].action.id`\'s reason, and `does` says what is removed, which is drawn.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.unit',
            'because' => 'What the ask an unask removes was for: an album or a whole artist, a book or a whole author or series. `target` names what the change was against and `does` says the ask is removed, and both are drawn; no requirement asks a reversal to name what an ask was for (`N1-R17`).',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.whole',
            'because' => 'Whether the curator held none of it before, which decides whether anything is removed at all. `does` says what going back does, which is drawn; no requirement asks a reversal to say what the curator held before (`N1-R17`).',
        ],
        [
            'path' => 'WatchEnvelope.would',
            'because' => 'The guard a run would keep — the data location, how often it looks, and the command it '
                . 'would run — which is exactly what a guard is owed before it starts. It is answered only by a '
                . 'rehearsal, and no argument the watch action takes over the web API asks for one, so no answer '
                . 'this app can ask for carries it: a guard started here is a real one, and its answer arrives '
                . 'without this. The gap is in `WhatTheContractDoesNotCarryTest`, and this is read the day an '
                . 'answer this app can ask for carries it.',
        ],
        [
            'path' => 'TunedEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'TunedEnvelope.channel',
            'because' => 'The channel it was opened for, echoed back: the app named the channel it pressed, and a renewal or a stop names the stream.',
        ],
        [
            'path' => 'TunedEnvelope.member',
            'because' => 'The member it was opened for, by name, echoed back, for `HeldEnvelope.member`\'s reason.',
        ],
        [
            'path' => 'TunedEnvelope.unlocated.code',
            'because' => 'The code that names why a channel has no location, for `HeldEnvelope.findings[].code`\'s reason.',
        ],
        [
            'path' => 'TunedEnvelope.unlocated.remedy',
            'because' => 'What to do about a channel having no location, for `HeldEnvelope.findings[].remedy`\'s reason.',
        ],
        [
            'path' => 'TitleEnvelope.rehearsed',
            'because' => WhatThisAppDoesNotRead::NEVER_ASKED_FOR_A_REHEARSAL,
        ],
        [
            'path' => 'TitleEnvelope.id',
            'because' => 'The member the title was read for, by the media server\'s id, echoed back, for `HeldEnvelope.member`\'s reason: the app named the member in the request.',
        ],
        [
            'path' => 'TitleEnvelope.member',
            'because' => 'The member the title was read for, by name, echoed back, for `HeldEnvelope.member`\'s reason.',
        ],
        [
            'path' => 'TitleEnvelope.title.poster',
            'because' => 'Where the title\'s poster is served at the door, for `HeldEnvelope.holdings[].poster`\'s reason: '
                . 'the title\'s page letters its poster with its name (`N3-R24`).',
        ],
        [
            'path' => 'TitleEnvelope.title.backdrop',
            'because' => 'Where the title\'s backdrop is served at the door, for `HeldEnvelope.holdings[].poster`\'s reason.',
        ],
        [
            'path' => 'TitleEnvelope.title.seasons[].id',
            'because' => 'What the media server tells a season apart by. A season is drawn by its name, in the core\'s order, '
                . 'and nothing here asks for one season on its own.',
        ],
        [
            'path' => 'TitleEnvelope.title.seasons[].number',
            'because' => 'Where a season falls in the series. A season is drawn by its name, which the media server '
                . 'writes with its number in it, in the core\'s order.',
        ],
        [
            'path' => 'TitleEnvelope.title.seasons[].episodes[].poster',
            'because' => 'Where an episode\'s picture is served at the door, for `HeldEnvelope.holdings[].poster`\'s reason.',
        ],
        [
            'path' => 'TitleEnvelope.title.seasons[].episodes[].backdrop',
            'because' => 'Where an episode\'s backdrop is served at the door, for `HeldEnvelope.holdings[].poster`\'s reason.',
        ],
        [
            'path' => 'TitleEnvelope.title.seasons[].episodes[].medium',
            'because' => 'What kind of thing an episode is, which is always an episode: it is listed under its season.',
        ],
        [
            'path' => 'TitleEnvelope.title.seasons[].episodes[].year',
            'because' => 'The year an episode came out. The title\'s page dates the title, and an episode is drawn by its '
                . 'number, its name and how long it runs; no companion requirement asks for an episode\'s year.',
        ],
        [
            'path' => 'TitleEnvelope.title.unlocated.code',
            'because' => 'The code that names why the title has no location, for `HeldEnvelope.findings[].code`\'s reason.',
        ],
        [
            'path' => 'TitleEnvelope.title.unlocated.remedy',
            'because' => 'What to do about the title having no location, for `HeldEnvelope.findings[].remedy`\'s reason.',
        ],
        [
            'path' => 'TitleEnvelope.title.seasons[].episodes[].unlocated.code',
            'because' => 'The code that names why an episode has no location, for `HeldEnvelope.findings[].code`\'s reason.',
        ],
        [
            'path' => 'TitleEnvelope.title.seasons[].episodes[].unlocated.remedy',
            'because' => 'What to do about an episode having no location, for `HeldEnvelope.findings[].remedy`\'s reason.',
        ],
        [
            'path' => 'UpdateEnvelope.applied[].detail',
            'because' => 'What went wrong for one service, in the core\'s words. `N2-R18` has the app report '
                . 'how the update ended for each service and tell the four endings apart, which the row does. '
                . 'A detail line under each is `G4-R4`\'s shape and `G4-R4` is about an error; this is an '
                . 'outcome. Worth raising rather than assuming.',
        ],
        [
            'path' => 'UpdateEnvelope.applied[].from',
            'because' => 'The version a service came off. `N2-R18` asks what became of it, not what it was — '
                . 'and the app already says what the stack is on now.',
        ],
        [
            'path' => 'UpdateEnvelope.applied[].to',
            'because' => 'The version it was going to, and the same answer.',
        ],
        [
            'path' => 'UpdateEnvelope.changelog.releases[].patches',
            'because' => 'The same, for what a release fixes.',
        ],
        [
            'path' => 'UpdateEnvelope.changelog.releases[].released_on',
            'because' => 'When a release was published. `N2-R13` has a reading carry its age wherever it is '
                . 'shown, which is about how old the *app\'s* answer is rather than how old a release is.',
        ],
        [
            'path' => 'UpdateEnvelope.changelog.requirements',
            'because' => 'Which requirement each release shipped, with a link. That is the spec talking about '
                . 'itself, and an operator deciding whether tonight is the night is not reading requirement '
                . 'identifiers.',
        ],
        [
            'path' => 'UpdateEnvelope.changelog.running.carried',
            'because' => 'What the release in use brought forward from the one before it. The app reads a '
                . 'release\'s version, what it delivers, whether the household would notice and whether it was '
                . 'taken back, which is what `N2-R16` and `E5-R6` ask of it; the rest of the entry is a '
                . 'changelog screen nobody has asked for.',
        ],
        [
            'path' => 'UpdateEnvelope.changelog.running.patches',
            'because' => 'The same, for what the release in use fixes.',
        ],
        [
            'path' => 'UpdateEnvelope.changelog.running.released_on',
            'because' => 'The same, for when it was published.',
        ],
        [
            'path' => 'UpdateEnvelope.changelog.running.tag',
            'because' => 'The name the release was published under, beside the version it is. Two names for one '
                . 'release on one screen is the shape an operator reads as two releases, and `N2-R15` asks for '
                . 'the one the stack reports itself as being on.',
        ],
        [
            'path' => 'UpdateEnvelope.changelog.running.groups',
            'because' => 'The release notes for the version in use, grouped and entry by entry, and everything '
                . 'under them. `N2-R16` has the stack answer whether the household will notice, which it does '
                . 'in a flag beside this. The notes are drawn on the version screen, which reads them off the '
                . '`version` envelope.',
        ],
        [
            'path' => 'VersionEnvelope.attestation_status',
            'because' => 'When the list an Android phone key\'s attestation is checked against was taken. Whether '
                . 'a phone key is accepted is the stack\'s decision at registration, and a refusal is shown in its '
                . 'words (`N29-R9`); the date of the list behind it is nothing an operator acts on from a phone.',
        ],
        [
            'path' => 'VersionEnvelope.supported_schema',
            'because' => 'The generations of the stack\'s own definition this copy of lemonfiber reads. Whether '
                . 'a definition is one it can read is the machine\'s decision, taken before anything is shown, '
                . 'and a list of generation numbers is nothing an operator can act on from a phone; the version '
                . 'screen names the stack by the version it runs instead.',
        ],
        [
            'path' => 'VersionEnvelope.changelog.releases',
            'because' => 'Every release the record holds. The version screen answers what runs and what the '
                . 'running release changed (`N14-R7`); the list of releases is the update screen\'s, which reads '
                . 'the same list off the `update` envelope.',
        ],
        [
            'path' => 'VersionEnvelope.changelog.requirements',
            'because' => 'Which requirement each release shipped, for `UpdateEnvelope.changelog.requirements`\'s reason.',
        ],
        [
            'path' => 'VersionEnvelope.changelog.running.carried',
            'because' => 'What the release in use brought forward from the one before it, for '
                . '`UpdateEnvelope.changelog.running.carried`\'s reason.',
        ],
        [
            'path' => 'VersionEnvelope.changelog.running.patches',
            'because' => 'The same, for what the release in use fixes.',
        ],
        [
            'path' => 'VersionEnvelope.changelog.running.released_on',
            'because' => 'The same, for when it was published.',
        ],
        [
            'path' => 'VersionEnvelope.changelog.running.tag',
            'because' => 'The name the release was published under, for `UpdateEnvelope.changelog.running.tag`\'s reason.',
        ],
        [
            'path' => 'VersionEnvelope.changelog.running.groups[].entries[].reference',
            'because' => 'Where a change was reviewed. The notes are read for what changed, in the stack\'s own '
                . 'words; a link to a review on a forge is not something an operator decides anything with.',
        ],
        [
            'path' => 'VersionEnvelope.changelog.running.groups[].entries[].requirements',
            'because' => 'Which requirements a change served, for `UpdateEnvelope.changelog.requirements`\'s reason.',
        ],
        [
            'path' => 'UpdateEnvelope.changes[].because',
            'because' => 'Why the stack would make this change. `N2-R17` has the confirmation name the services '
                . 'an update would change, and a reason per service is a paragraph where a list belongs.',
        ],
        [
            'path' => 'UpdateEnvelope.changes[].current',
            'because' => 'The version a service is on. Said once for the stack (`N2-R15`) rather than per '
                . 'service, because a confirmation is about the evening rather than about nineteen numbers.',
        ],
        [
            'path' => 'UpdateEnvelope.changes[].target',
            'because' => 'The version it would go to, and the same answer.',
        ],
        [
            'path' => 'UpdateEnvelope.changes[].jump',
            'because' => 'How large the version jump is — major, minor, patch, or untellable. `N2-R16` already '
                . 'has the stack answer the question an operator is actually asking, which is whether the '
                . 'household will notice; a semantic-version magnitude is a different claim and a weaker one.',
        ],
        [
            'path' => 'UpdateEnvelope.backup',
            'because' => 'The snapshot taken before a run. `N2-R19` has the app say which way back the stack '
                . 'named, and the stack performs it — naming the snapshot would be this app describing a file '
                . 'it cannot reach. `app-modules/backups/src/README.md` holds the rest of this answer.',
        ],
        [
            'path' => 'UpdateEnvelope.confirmed',
            'because' => 'Whether the run that answered was agreed to. The reading this app asks for never is, '
                . 'and `N2-R17` is about the operator confirming *here*, before it runs — reading the stack\'s '
                . 'own flag would let a confirmation somewhere else stand in for the one this app asked for.',
        ],
        [
            'path' => 'UpdateEnvelope.interrupted',
            'because' => 'Each download a run interrupted. `N2-R42` has the operator read each one by name before going ahead over it; no `N` requirement asks for them again afterwards (`N1-R17`).',
        ],
        [
            'path' => 'UpdateEnvelope.in_flight',
            'because' => 'What the download clients are still transferring, named so an operator can tell '
                . 'whether what they are waiting for is among them. `E1-R12` has an update report these '
                . 'before it runs; no `N2` requirement asks the app to, and the downloads screen is where an '
                . 'operator reads what is in flight.',
        ],
        [
            'path' => 'WiringEnvelope.wired[].origin',
            'because' => 'Where the service asking came from: this build\'s stack or a named plugin. Each link '
                . 'is drawn with the service asking, what it reaches and where each service it reaches came '
                . 'from; no requirement asks where the one asking came from.',
        ],
        [
            'path' => 'WiringEnvelope.unfilled[].native',
            'because' => 'The upstream\'s own API an unanswered ask talks in, where no filler declares it. The ask is drawn as answered by nothing, which it is, and no requirement asks which API it talks in.',
        ],
        [
            'path' => 'WiringEnvelope.wired[].reaches.native',
            'because' => 'The upstream\'s own API an ask reaches in place of the adapter that fronts it. The screen names the service the ask reaches, which is what an operator acts on, and no requirement asks which API it talks in.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.service',
            'because' => 'The service a run or an unreplaced certificate is about. `target` names what the change was against and `does` says what going back did, and both are drawn; the service beside them is the instruction the stack carried out with.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.curator',
            'because' => 'The curator a quality sync is left on. `target` names the curator the change was against and `does` says what going back did, and both are drawn; the curator beside them is the target said again.',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.running',
            'because' => 'Whether going back leaves a service running. `does` says the run went back, which is drawn; whether that left it running or stopped is what the services listing shows, and no requirement asks a reversal to say it again (`N1-R17`).',
        ],
        [
            'path' => 'UndoEnvelope.reversed[].action.secret',
            'because' => 'The minted secret a reseed writes back into a starting file, by its id and never a value. The reversal is drawn by what it does and its target, and no requirement asks for the secret apart from it.',
        ],
        [
            'path' => 'WiringEnvelope.unfilled[].files',
            'because' => 'The medium an unanswered ask asked a filler of. The ask is drawn as answered by nothing, which it is, and no requirement asks which medium it files.',
        ],
        [
            'path' => 'WiringEnvelope.wired[].reaches.files',
            'because' => 'The medium the filler an ask reaches files, where the ask is narrowed to one. The screen names the service the ask reaches, and no requirement asks which medium it files.',
        ],
        [
            'path' => 'WiringEnvelope.unfilled[].media_types',
            'because' => 'The media an unanswered ask asked a filler of. The ask is drawn as answered by nothing, which it is, and no requirement asks which media it names.',
        ],
        [
            'path' => 'WiringEnvelope.wired[].reaches.media_types',
            'because' => 'The media the fillers an ask reaches file, where the ask is narrowed to those. The screen names the service the ask reaches, and no requirement asks which media it files.',
        ],
        [
            'path' => 'UninstallEnvelope.manifest.backups.alone',
            'because' => 'Whether the backups are all that is left. Where they are, `StoredEnvelope.only_backups` carries them, which is read.',
        ],
        [
            'path' => 'UninstallEnvelope.manifest.backups.marked',
            'because' => 'Each archive a new install leaves when it prunes its own. No `N` requirement asks the app to name them (`N1-R17`).',
        ],
        [
            'path' => 'UninstallEnvelope.manifest.backups.newest_made',
            'because' => 'When the newest archive was made. `N13-R22` asks how one is put back, which its path answers, and not when it was made (`N1-R17`).',
        ],
        [
            'path' => 'UninstallEnvelope.removal.backups.alone',
            'because' => 'Whether the backups are all that is left. Where they are, `StoredEnvelope.only_backups` carries them, which is read.',
        ],
        [
            'path' => 'UninstallEnvelope.removal.backups.marked',
            'because' => 'Each archive a new install leaves when it prunes its own. No `N` requirement asks the app to name them (`N1-R17`).',
        ],
        [
            'path' => 'UninstallEnvelope.removal.backups.newest_made',
            'because' => 'When the newest archive was made. `N13-R22` asks how one is put back, which its path answers, and not when it was made (`N1-R17`).',
        ],
        [
            'path' => 'UpdateEnvelope.proved[].said',
            'because' => 'The last lines a service wrote where asking its proof established nothing. No `N` requirement asks a proof to carry them (`N1-R17`): what a proof came to, with why, is read.',
        ],
        [
            'path' => 'UninstallEnvelope.manifest.coming_unread[].protocol',
            'because' => 'The kind of client that did not say what it is downloading. The app names the client by its service, which `N13-R14` asks for; the kind is asked of a client that holds a download.',
        ],
        [
            'path' => 'UpdateEnvelope.in_flight_unread',
            'because' => 'Each download client that did not say what it is downloading. The app asks `GET /api/in-flight` for the same before the yes to an update, for `UpdateEnvelope.in_flight`\'s reason.',
        ],
        [
            'path' => 'UpdateEnvelope.interrupted_unread',
            'because' => 'Each such client a run stopped, for `UpdateEnvelope.interrupted`\'s reason.',
        ],
    ];
}
