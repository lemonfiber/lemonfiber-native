<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * The paths this app does not read on the update the `plugins` envelope carries, and why.
 *
 * Apart from {@see UnreadOnThePluginsEnvelope} for its size. An update carries
 * an install's whole account, so most rows here repeat an install row's
 * decision at a second place, and say so.
 *
 * Part of {@see WhatThisAppDoesNotRead::rows()}.
 */
final readonly class UnreadOnThePluginUpdates
{
    /** @var list<array{path: string, because: string}> */
    public const array ROWS = [
        [
            'path' => 'PluginsEnvelope.update.install.would.manifest',
            'because' => 'The SHA-256 of the manifest the plugin was installed from. Whether it was reviewed, where it came from, its revision and what signed it are drawn (`N25-R8`); matching the digest against the catalogue is the stack\'s check, and not one the operator is asked to make.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.contests[].candidates',
            'because' => 'Every service that can be chosen to fill a contested capability. The claimants are read and drawn, and the choice is made on the Connections screen, which reads who may be chosen from the wiring itself.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.contests[].now.service',
            'because' => 'The id of the service that fills a contested capability until then. It is drawn by what people call it, which is read.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.standing_by[].filler.service',
            'because' => 'The id of the service that goes on filling a capability. It is drawn by what people call it, which is read.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.standing_by[].candidate.service',
            'because' => 'The id of the plugin\'s own service, for `PluginsEnvelope.update.install.standing_by[].filler.service`\'s reason: the choice is made on the Connections screen, which reads it from the wiring.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.marked',
            'because' => 'As `PluginsEnvelope.installed[].marked`: an update carries the new version\'s install account whole, and its marks are the status read\'s.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.tree',
            'because' => 'As `PluginsEnvelope.install.would.tree`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.images[].built_on',
            'because' => 'As `PluginsEnvelope.installed[].images[].built_on`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.forms',
            'because' => 'An update\'s account of the forms the plugin joins, for `PluginsEnvelope.install.would.forms`\'s reason.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.awaits',
            'because' => 'The forms an updated plugin waits on, for `PluginsEnvelope.install.awaits`\'s reason.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.against',
            'because' => 'As `PluginsEnvelope.install.against`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.proofs[].came_to.declared[].constraint',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].constraint`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.proofs[].came_to.declared[].fixture',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].fixture`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.proofs[].came_to.declared[].held',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].held`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.proofs[].came_to.declared[].place',
            'because' => 'As `PluginsEnvelope.install.proofs[].came_to.declared[].place`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.proofs[].of',
            'because' => 'As `PluginsEnvelope.install.proofs[].of`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.asks',
            'because' => 'As `PluginsEnvelope.install.asks`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.recipes_ran',
            'because' => 'As `PluginsEnvelope.install.recipes_ran`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].before',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].before`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.category',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.category`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.caused_by',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.caused_by`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.check',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.check`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.onset',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.onset`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.origin',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.origin`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.said',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.said`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.service',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.service`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.service_name',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.service_name`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.verdict',
            'because' => 'As `PluginsEnvelope.install.verified.broke[].now.verdict`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].before',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].before`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.category',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.category`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.caused_by',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.caused_by`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.check',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.check`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.onset',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.onset`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.origin',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.origin`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.said',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.said`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.service',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.service`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.service_name',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.service_name`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.verdict',
            'because' => 'As `PluginsEnvelope.install.verified.unsettled[].now.verdict`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.contributions',
            'because' => 'As `PluginsEnvelope.install.would.contributions`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.claims',
            'because' => 'As `PluginsEnvelope.install.would.declared.claims`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.overrides',
            'because' => 'As `PluginsEnvelope.install.would.declared.overrides`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.reaches',
            'because' => 'As `PluginsEnvelope.install.would.declared.reaches`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.stops',
            'because' => 'As `PluginsEnvelope.install.would.declared.stops`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.description',
            'because' => 'As `PluginsEnvelope.install.would.description`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.installed_at',
            'because' => 'As `PluginsEnvelope.install.would.installed_at`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.provides',
            'because' => 'As `PluginsEnvelope.install.would.provides`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.run_proofs[].why',
            'because' => 'As `PluginsEnvelope.install.would.run_proofs[].why`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.run_proofs[].run',
            'because' => 'As `PluginsEnvelope.update.install.would.run_proofs[].why`.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.run_proofs[].expect',
            'because' => 'As `PluginsEnvelope.update.install.would.run_proofs[].why`.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].asks',
            'because' => 'As `PluginsEnvelope.installed[].services[].asks`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].asks_for',
            'because' => 'As `PluginsEnvelope.installed[].services[].asks_for`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].config_path',
            'because' => 'As `PluginsEnvelope.installed[].services[].config_path`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].description',
            'because' => 'As `PluginsEnvelope.installed[].services[].description`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].digest',
            'because' => 'As `PluginsEnvelope.installed[].services[].digest`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].memory_mib',
            'because' => 'As `PluginsEnvelope.installed[].services[].memory_mib`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].fields',
            'because' => 'As `PluginsEnvelope.installed[].services[].fields`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].fronts',
            'because' => 'As `PluginsEnvelope.installed[].services[].fronts`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].health',
            'because' => 'As `PluginsEnvelope.installed[].services[].health`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].hidden',
            'because' => 'As `PluginsEnvelope.installed[].services[].hidden`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].icon',
            'because' => 'As `PluginsEnvelope.installed[].services[].icon`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].image',
            'because' => 'As `PluginsEnvelope.installed[].services[].image`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].built_on',
            'because' => 'As `PluginsEnvelope.installed[].services[].built_on`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].listens',
            'because' => 'As `PluginsEnvelope.installed[].services[].listens`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].contract',
            'because' => 'As `PluginsEnvelope.installed[].services[].contract`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].media_types',
            'because' => 'As `PluginsEnvelope.installed[].services[].media_types`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].name',
            'because' => 'As `PluginsEnvelope.installed[].services[].name`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].native',
            'because' => 'As `PluginsEnvelope.installed[].services[].native`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].networks',
            'because' => 'As `PluginsEnvelope.installed[].services[].networks`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].provides',
            'because' => 'As `PluginsEnvelope.installed[].services[].provides`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].reached',
            'because' => 'As `PluginsEnvelope.installed[].services[].reached`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].reaches',
            'because' => 'As `PluginsEnvelope.installed[].services[].reaches`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].replaces',
            'because' => 'As `PluginsEnvelope.installed[].services[].replaces`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].shape',
            'because' => 'As `PluginsEnvelope.installed[].services[].shape`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].speaks',
            'because' => 'As `PluginsEnvelope.installed[].services[].speaks`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].starting',
            'because' => 'As `PluginsEnvelope.installed[].services[].starting`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].tag',
            'because' => 'As `PluginsEnvelope.installed[].services[].tag`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].takes_data',
            'because' => 'As `PluginsEnvelope.installed[].services[].takes_data`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].upstream',
            'because' => 'As `PluginsEnvelope.installed[].services[].upstream`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.broke[].now.disruptive',
            'because' => 'The rest of a check\'s finding. The screen names the check by its title, which is how the health '
                . 'screen lists it, and the health screen draws the whole finding.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.verified.unsettled[].now.disruptive',
            'because' => 'The rest of a check\'s finding. The screen names the check by its title, which is how the health '
                . 'screen lists it, and the health screen draws the whole finding.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.request_proofs[].why',
            'because' => 'As `PluginsEnvelope.install.would.request_proofs[].why`: the record an install would settle is the record of an installed plugin, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.request_proofs[].request',
            'because' => 'As `PluginsEnvelope.update.install.would.request_proofs[].why`.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.request_proofs[].expect',
            'because' => 'As `PluginsEnvelope.update.install.would.request_proofs[].why`.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.recipes[].inputs[].secret',
            'because' => 'Whether the value an input asks for is a secret. The app takes no value a recipe asks for, secret or not (`N25-R20`): it names what the input asks for and says the recipe is run at the web console or the terminal, which reads the same either way.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.secrets[].for',
            'because' => 'As `PluginsEnvelope.installed[].declared.secrets[].for`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.secrets[].lapses_s',
            'because' => 'As `PluginsEnvelope.installed[].declared.secrets[].lapses_s`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.secrets[].minted',
            'because' => 'As `PluginsEnvelope.installed[].declared.secrets[].minted`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.secrets[].needed_to_start',
            'because' => 'As `PluginsEnvelope.installed[].declared.secrets[].needed_to_start`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.secrets[].needs',
            'because' => 'As `PluginsEnvelope.installed[].declared.secrets[].needs`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.secrets[].of',
            'because' => 'As `PluginsEnvelope.installed[].declared.secrets[].of`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.secrets[].was',
            'because' => 'As `PluginsEnvelope.installed[].declared.secrets[].was`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.declared.secrets[].why',
            'because' => 'As `PluginsEnvelope.installed[].declared.secrets[].why`: an update carries the new version\'s install account whole, and the one reader reads both.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.proofs[].said',
            'because' => 'The last lines a service wrote where asking its proof established nothing. No `N` requirement asks a proof to carry them (`N1-R17`): what a proof came to, with why, is read.',
        ],
        [
            'path' => 'PluginsEnvelope.update.install.would.services[].offers',
            'because' => 'What a plugin\'s service offers of each contract it fills, as its manifest says. The plugin is drawn by what an install of it changes and leaves; no `N` requirement asks which operations it offers (`N1-R17`).',
        ],
    ];
}
