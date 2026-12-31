<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Http\ActRequest;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AFormatChoiceMade;
use Modules\Kernel\Api\AFormatInForce;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\APresetInForce;
use Modules\Kernel\Api\APresetToChoose;
use Modules\Kernel\Api\AReviewedChoice;
use Modules\Kernel\Api\ChoosingQuality;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\ThePresetsInForce;
use Modules\Kernel\Api\TheQualityChosen;
use Modules\Kernel\Api\WhatAChoiceMayBeMadeFrom;
use Modules\Kernel\Api\WhatBecameOfTheChoice;
use Modules\Kernel\Api\WhatMusicIsSetTo;
use Modules\Kernel\Api\WhatTheChoiceCameTo;
use Modules\Kernel\Api\WordsToChooseFrom;
use Modules\Sdk\Api\Graders;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\AReviewAgreedTo;
use Tests\Support\Fakes\AStackThatChoosesQuality;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

// The ChoosingQuality contract, run against the adapter and against the fake.
//
// `G2`'s shape. What both must keep is that reviewing and agreeing are two
// calls, and that what came back is the stack's whole answer: every preset in
// force with what an hour of it costs, music in its own terms, and what became
// of the choice — a pending one and a rehearsed one each told apart from one
// that was recorded.

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** The machine whose quality is chosen. */
function theMachineWhoseQualityIsChosen(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('q', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

function theSessionQualityIsChosenOn(): Session
{
    return Session::of('a-session-not-a-secret');
}

/**
 * One preset in force, as the wire carries it.
 *
 * @return array<string, mixed>
 */
function aPresetOnTheWire(string $scope = 'everything', string $preset = 'Balanced', bool $transcodes = false): array
{
    return [
        'scope' => $scope,
        'preset' => $preset,
        'means' => 'Looks right on a TV',
        'resolution' => '1080p, good encodes',
        'size_per_hour' => '~2 GB',
        'transcoding' => 'Plays directly on most devices',
        'needs_transcoding_here' => $transcodes,
    ];
}

/**
 * The music format in force, as the wire carries it.
 *
 * @return array<string, string>
 */
function aFormatOnTheWire(): array
{
    return [
        'scope' => 'music',
        'format' => 'Lossless',
        'means' => 'CD quality, nothing thrown away',
        'targets' => 'FLAC',
        'size_per_hour' => '~300 MB',
        'note' => 'Some players need it converted',
    ];
}

/**
 * What a stack sends about the quality in force.
 *
 * @param  list<array<string, mixed>>|null  $choices
 * @param  array<string, string>|null  $music
 * @return array<string, mixed>
 */
function whatAStackSaysOfItsQuality(
    ?array $choices = null,
    ?array $music = null,
    string $disposition = 'shown',
    bool $customised = false,
): array {
    return [
        'api_version' => 1,
        'kind' => 'quality',
        'data' => [
            'rehearsed' => false,
            'choices' => $choices ?? [aPresetOnTheWire(), aPresetOnTheWire('movies', 'Maximum', transcodes: true)],
            'music' => $music,
            'disposition' => $disposition,
            'customised' => $customised,
            'offered' => ['presets' => ['Standard', 'Maximum'], 'formats' => ['mp3', 'flac'], 'media_types' => ['movies', 'tv']],
        ],
    ];
}

/**
 * A quality answer with one field of its payload replaced.
 *
 * @return array<string, mixed>
 */
function aQualityAnswerWith(string $field, mixed $value): array
{
    $answer = whatAStackSaysOfItsQuality();
    $data = $answer['data'];
    $answer['data'] = [...(is_array($data) ? $data : []), $field => $value];

    return $answer;
}

/**
 * A quality answer with one field of its payload left out.
 *
 * @return array<string, mixed>
 */
function aQualityAnswerWithout(string $field): array
{
    $data = whatAStackSaysOfItsQuality()['data'];

    return [
        'api_version' => 1,
        'kind' => 'quality',
        'data' => array_diff_key(is_array($data) ? $data : [], [$field => true]),
    ];
}

/**
 * What a stack sends about a format chosen for music.
 *
 * @param  array<mixed>|null  $outcome
 * @return array<string, mixed>
 */
function whatAStackSaysOfAFormatChosen(?array $outcome = ['state' => 'started'], string $disposition = 'recorded'): array
{
    return [
        'api_version' => 1,
        'kind' => 'music',
        'data' => ['choice' => aFormatOnTheWire(), 'disposition' => $disposition, 'outcome' => $outcome, 'rehearsed' => false, 'changes' => 'What is fetched from now on, and nothing already here'],
    ];
}

/**
 * A music answer's payload, for replacing one field of it.
 *
 * @return array<string, mixed>
 */
function aFormatChoiceData(): array
{
    return ['choice' => aFormatOnTheWire(), 'disposition' => 'recorded', 'outcome' => ['state' => 'started'], 'rehearsed' => false, 'changes' => 'What is fetched from now on, and nothing already here'];
}

/** The quality a fake stands in with, the same as the adapter's answer above. */
function theQualityTheFakeHolds(): TheQualityChosen
{
    return TheQualityChosen::reported(
        ThePresetsInForce::of(
            APresetInForce::reported('everything', 'Balanced', 'Looks right on a TV', '1080p, good encodes', '~2 GB', 'Plays directly on most devices', transcodesHere: false),
            APresetInForce::reported('movies', 'Maximum', 'Looks right on a TV', '1080p, good encodes', '~2 GB', 'Plays directly on most devices', transcodesHere: true),
        ),
        WhatMusicIsSetTo::unset(),
        WhatBecameOfTheChoice::Shown,
        customised: false,
        offered: WhatAChoiceMayBeMadeFrom::of(WordsToChooseFrom::under('presets', 'Standard', 'Maximum'), WordsToChooseFrom::under('formats', 'mp3', 'flac'), WordsToChooseFrom::under('media_types', 'movies', 'tv')),
        changes: '',
    );
}

/** The quality in force, as one line. */
function theQualityAsText(TheQualityChosen $chosen): string
{
    $presets = [];

    foreach ($chosen->presets() as $preset) {
        $presets[] = implode('/', [
            $preset->scope(),
            $preset->preset(),
            $preset->means(),
            $preset->resolution(),
            $preset->sizePerHour(),
            $preset->transcoding(),
            $preset->transcodesHere() ? 'here' : 'direct',
        ]);
    }

    return sprintf(
        '%s|%s|%s/%s/%s|%s|%s|%s',
        implode(';', $presets),
        $chosen->music()->either(
            set: static fn(AFormatInForce $format): TheWordCarriedOut => new TheWordCarriedOut(theFormatAsText($format)),
            unset: static fn(): TheWordCarriedOut => new TheWordCarriedOut('no music'),
        )->said,
        implode(',', iterator_to_array($chosen->offered()->presets(), preserve_keys: false)),
        implode(',', iterator_to_array($chosen->offered()->formats(), preserve_keys: false)),
        implode(',', iterator_to_array($chosen->offered()->kinds(), preserve_keys: false)),
        $chosen->changes(),
        $chosen->became()->value,
        $chosen->customised() ? 'edited' : 'as written',
    );
}

/** A music format, as one line. */
function theFormatAsText(AFormatInForce $format): string
{
    return implode('/', [$format->scope(), $format->format(), $format->means(), $format->targets(), $format->sizePerHour(), $format->note()]);
}

/** What reading the quality came to, as one line. */
function howTheQualityReadsAsText(ChoosingQuality $choosing): string
{
    return $choosing->inForceOn(theMachineWhoseQualityIsChosen(), theSessionQualityIsChosenOn())->either(
        found: static fn(TheQualityChosen $chosen): TheWordCarriedOut => new TheWordCarriedOut(theQualityAsText($chosen)),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused:%s', $why->kind()->value)),
    )->said;
}

/** What a choice came to, as one line. */
function howAChoiceCameBackAsText(WhatTheChoiceCameTo $came): string
{
    return $came->either(
        inForce: static fn(TheQualityChosen $chosen): TheWordCarriedOut => new TheWordCarriedOut(theQualityAsText($chosen)),
        forMusic: static fn(AFormatChoiceMade $made): TheWordCarriedOut => new TheWordCarriedOut(sprintf(
            'music:%s|%s|%s|%s|%s',
            theFormatAsText($made->format()),
            $made->changes(),
            $made->became()->value,
            $made->applied()->saidOnTheScreen(),
            $made->applied()->detail(),
        )),
        underway: static fn(Job $job): TheWordCarriedOut => new TheWordCarriedOut(sprintf('underway:%s', $job->shown())),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused:%s', $why->kind()->value)),
    )->said;
}

/** The adapter, answering every request with the body given. */
function gradersAnswering(mixed $body, int $status = 200): Graders
{
    MockClient::destroyGlobal();
    MockClient::global([MockResponse::make($body, $status)]);

    return new Graders(new PinnedClients(), SequencedEntropy::counting());
}

/** Choosing through the adapter, answered with the body given. */
function aChoiceAnsweredWith(mixed $body, ?AReviewedChoice $agreed = null): string
{
    return howAChoiceCameBackAsText(gradersAnswering($body)->agreedTo(
        theMachineWhoseQualityIsChosen(),
        theSessionQualityIsChosenOn(),
        $agreed ?? AReviewAgreedTo::preset('maximum', 'movies'),
    ));
}

/**
 * The body the adapter last sent, with the action it was sent to.
 *
 * @return array{string, mixed}
 */
function whatTheGradersSent(): array
{
    $sent = MockClient::getGlobal()?->getLastRequest();

    return $sent instanceof ActRequest ? [$sent->resolveEndpoint(), $sent->body()->all()] : ['', null];
}

/**
 * Both ways of reading the quality, each set up to produce the same answer.
 *
 * @return array<string, Closure(): ChoosingQuality>
 */
function everyWayOfReadingTheQuality(): array
{
    return [
        'the fake' => static fn(): ChoosingQuality => AStackThatChoosesQuality::with(theQualityTheFakeHolds()),
        'the adapter' => static fn(): ChoosingQuality => gradersAnswering(whatAStackSaysOfItsQuality()),
    ];
}

foreach (everyWayOfReadingTheQuality() as $name => $build) {
    it(sprintf('%s answers with every preset in force, what it costs and whether it transcodes here', $name), function () use ($build): void {
        expect(howTheQualityReadsAsText($build()))->toBe(
            'everything/Balanced/Looks right on a TV/1080p, good encodes/~2 GB/Plays directly on most devices/direct;'
            . 'movies/Maximum/Looks right on a TV/1080p, good encodes/~2 GB/Plays directly on most devices/here'
            . '|no music|Standard,Maximum/mp3,flac/movies,tv||shown|as written',
        );
    });
}

it('the fake and the adapter both refuse rather than answer with nothing', function (): void {
    expect(howTheQualityReadsAsText(gradersAnswering(['nothing' => 'the contract knows'], 500)))->toBe('refused:no_answer')
        ->and(howTheQualityReadsAsText(AStackThatChoosesQuality::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))))->toBe('refused:no_answer');
});

it('the fake keeps reviewing apart from agreeing', function (): void {
    $fake = AStackThatChoosesQuality::with(theQualityTheFakeHolds());
    $asked = APresetToChoose::named('maximum', 'movies');
    $agreed = AReviewAgreedTo::preset('maximum', 'movies');

    $fake->wouldBe(theMachineWhoseQualityIsChosen(), theSessionQualityIsChosenOn(), $asked);

    expect([$fake->choices(), $fake->yeses(), $fake->chosen(), $fake->agreed()])->toBe([1, 0, $asked, null]);

    $fake->agreedTo(theMachineWhoseQualityIsChosen(), theSessionQualityIsChosenOn(), $agreed);

    expect([$fake->choices(), $fake->yeses(), $fake->agreed()])->toBe([1, 1, $agreed]);
});

it('reads music in its own terms, with its format and what that means', function (): void {
    $read = howTheQualityReadsAsText(gradersAnswering(whatAStackSaysOfItsQuality(music: aFormatOnTheWire())));

    expect($read)->toContain('|music/Lossless/CD quality, nothing thrown away/FLAC/~300 MB/Some players need it converted|');
});

it('reads music left out altogether as none set, as it reads music sent as nothing', function (): void {
    expect(howTheQualityReadsAsText(gradersAnswering(aQualityAnswerWithout('music'))))->toContain('|no music|');
});

it('reads a hand-edited configuration as edited, and every disposition as the stack wrote it', function (string $disposition): void {
    expect(howTheQualityReadsAsText(gradersAnswering(whatAStackSaysOfItsQuality(disposition: $disposition, customised: true))))
        ->toEndWith(sprintf('|%s|edited', $disposition));
})->with(['shown', 'recorded', 'rehearsed', 'pending', 'unchanged', 'reapplied', 'would-reapply']);

it('reads a disposition this app has no word for as something, with the rest of the quality as the stack gave it', function (): void {
    expect(howTheQualityReadsAsText(gradersAnswering(whatAStackSaysOfItsQuality(disposition: 'from-a-newer-stack', customised: true))))
        ->toBe(str_replace('|shown|edited', '|something|edited', howTheQualityReadsAsText(gradersAnswering(whatAStackSaysOfItsQuality(disposition: 'shown', customised: true)))));
});

it('refuses a quality answer it cannot read rather than drawing part of one', function (string $field, mixed $value): void {
    expect(howTheQualityReadsAsText(gradersAnswering(aQualityAnswerWith($field, $value))))->toBe('refused:answer_unreadable');
})->with([
    'a disposition that is not a word' => ['disposition', 3],
    'customised that is not yes or no' => ['customised', 'yes'],
    'choices that are not a list' => ['choices', 'Balanced'],
    'a choice that is not a table' => ['choices', ['Balanced']],
    'a choice with a blank preset' => ['choices', [aPresetOnTheWire(preset: ' ')]],
    'a choice whose transcoding here is not yes or no' => ['choices', [[...aPresetOnTheWire(), 'needs_transcoding_here' => 'no']]],
    'a choice with no resolution' => ['choices', [array_diff_key(aPresetOnTheWire(), ['resolution' => true])]],
    'music that is not a table' => ['music', 'Lossless'],
    'music with a blank format' => ['music', [...aFormatOnTheWire(), 'format' => '']],
]);

it('refuses a quality answer missing a field the contract requires', function (string $field): void {
    expect(howTheQualityReadsAsText(gradersAnswering(aQualityAnswerWithout($field))))->toBe('refused:answer_unreadable');
})->with(['choices', 'disposition', 'customised']);

it('refuses a quality answer whose data is not a table', function (): void {
    expect(howTheQualityReadsAsText(gradersAnswering(['api_version' => 1, 'kind' => 'quality', 'data' => 'Balanced'])))
        ->toBe('refused:answer_unreadable');
});

it('says the credential was refused when the stack refuses it', function (): void {
    expect(howTheQualityReadsAsText(gradersAnswering(['error' => 'no'], 401)))->toBe('refused:credential_refused');
});

it('asks what a choice would come to as a rehearsal, without a yes, naming a kind only where it is for one', function (string $kind, ?string $sent): void {
    gradersAnswering(whatAStackSaysOfItsQuality(disposition: 'pending'))
        ->wouldBe(theMachineWhoseQualityIsChosen(), theSessionQualityIsChosenOn(), APresetToChoose::named('maximum', $kind));

    expect(whatTheGradersSent())->toBe(['/api/actions/quality-set', ['preset' => 'maximum', 'media_type' => $sent, 'offer' => null, 'dry_run' => true]]);
})->with(['for everything' => ['', null], 'for films' => ['movies', 'movies']]);



it('agrees to exactly the choice that was reviewed, under the name of that review', function (string $kind, ?string $sent): void {
    aChoiceAnsweredWith(whatAStackSaysOfItsQuality(disposition: 'recorded'), AReviewAgreedTo::preset('maximum', $kind));

    expect(whatTheGradersSent())->toBe(['/api/actions/quality-set', ['preset' => 'maximum', 'media_type' => $sent, 'offer' => AReviewAgreedTo::OFFER]]);
})->with(['for everything' => ['', null], 'for films' => ['movies', 'movies']]);

/**
 * What a stack answers a choice with where it reviewed it and recorded nothing.
 *
 * @return array<string, mixed>
 */
function aReviewOfAPresetOnTheWire(mixed $proposed): array
{
    $answer = aQualityAnswerWith('proposed', $proposed);
    $data = $answer['data'];

    return [...$answer, 'data' => [...(is_array($data) ? $data : []), 'disposition' => 'pending', 'offer' => 'read-now', 'changes' => 'What is fetched from now on']];
}

it('reads what was asked for apart from what is in force, with the name of the review', function (): void {
    $body = aReviewOfAPresetOnTheWire(aPresetOnTheWire('everything', 'Maximum', transcodes: true));
    $came = gradersAnswering($body)->wouldBe(theMachineWhoseQualityIsChosen(), theSessionQualityIsChosenOn(), APresetToChoose::named('maximum', ''))->either(
        inForce: static fn(TheQualityChosen $chosen): TheQualityChosen => $chosen,
        forMusic: static fn(AFormatChoiceMade $made): AFormatChoiceMade => $made,
        underway: static fn(Job $job): Job => $job,
        met: static fn(Obstacle $why): Obstacle => $why,
    );
    $proposed = $came instanceof TheQualityChosen ? $came->proposal(
        proposed: static fn(APresetInForce $asked): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%s/%s/%s', $asked->scope(), $asked->preset(), $asked->transcodesHere() ? 'here' : 'direct')),
        nothing: static fn(): TheWordCarriedOut => new TheWordCarriedOut('nothing'),
    )->said : 'another answer';

    expect($proposed)->toBe('everything/Maximum/here')
        ->and($came instanceof TheQualityChosen ? [$came->takesAYes(), $came->presets()->count()] : [])->toBe([true, 2])
        ->and($came instanceof TheQualityChosen ? $came->offer() : null)->toEqual(AnOffer::named('read-now'))
        ->and(WhatTheContractAccepts::complaintsAbout('QualityEnvelope', $body))->toBe([]);
});

it('refuses a review whose proposal it cannot read', function (mixed $proposed): void {
    expect(aChoiceAnsweredWith(aReviewOfAPresetOnTheWire($proposed)))->toBe('refused:answer_unreadable');
})->with([
    'not a table' => ['Maximum'],
    'no resolution' => [array_diff_key(aPresetOnTheWire(), ['resolution' => true])],
    'transcoding here that is not yes or no' => [[...aPresetOnTheWire(), 'needs_transcoding_here' => 'no']],
]);

it('reads the format on record that a reviewed one would take the place of', function (): void {
    $body = [...whatAStackSaysOfAFormatChosen(), 'data' => [...aFormatChoiceData(), 'disposition' => 'pending', 'outcome' => null, 'offer' => 'read-now', 'replaces' => [...aFormatOnTheWire(), 'format' => 'Compressed']]];
    $came = gradersAnswering($body)->wouldBe(theMachineWhoseQualityIsChosen(), theSessionQualityIsChosenOn(), APresetToChoose::named('lossless', 'music'))->either(
        inForce: static fn(TheQualityChosen $chosen): TheQualityChosen => $chosen,
        forMusic: static fn(AFormatChoiceMade $made): AFormatChoiceMade => $made,
        underway: static fn(Job $job): Job => $job,
        met: static fn(Obstacle $why): Obstacle => $why,
    );

    expect($came instanceof AFormatChoiceMade ? [$came->takesAYes(), $came->format()->format(), $came->replaces()->either(
        set: static fn(AFormatInForce $format): TheWordCarriedOut => new TheWordCarriedOut($format->format()),
        unset: static fn(): TheWordCarriedOut => new TheWordCarriedOut('none'),
    )->said] : [])->toBe([true, 'Lossless', 'Compressed'])
        ->and(WhatTheContractAccepts::complaintsAbout('MusicEnvelope', $body))->toBe([]);
});

it('follows a format the stack took on as a job, and refuses a job to a choice nobody agreed to', function (): void {
    $job = ['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'quality-set', 'job' => 'a-format']];

    expect(aChoiceAnsweredWith($job, AReviewAgreedTo::preset('lossless', 'music')))->toBe('underway:a-format')
        ->and(howAChoiceCameBackAsText(gradersAnswering($job)->wouldBe(theMachineWhoseQualityIsChosen(), theSessionQualityIsChosenOn(), APresetToChoose::named('lossless', 'music'))))->toBe('refused:answer_unreadable');
});

it('reads a format still being carried, one recorded, one whose review had moved, and one the stack no longer has', function (mixed $body, int $status, string $said): void {
    $going = gradersAnswering($body, $status)->whatBecameOf(theMachineWhoseQualityIsChosen(), theSessionQualityIsChosenOn(), Job::named('a-format'));

    expect($going->either(
        stillRunning: static fn(): TheWordCarriedOut => new TheWordCarriedOut('still running'),
        done: static fn(AFormatChoiceMade $made): TheWordCarriedOut => new TheWordCarriedOut($made->became()->value),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->value),
        moved: static fn(): TheWordCarriedOut => new TheWordCarriedOut('moved'),
    )->said)->toBe($said);
})->with([
    'still carried' => [['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'quality-set', 'job' => 'a-format', 'state' => 'running']], 202, 'still running'],
    'recorded' => [whatAStackSaysOfAFormatChosen(), 200, 'recorded'],
    'its review had moved' => [whatAStackSaysOfAFormatChosen(null, 'pending'), 200, 'pending'],
    'no longer had' => [['error' => 'no such job'], 404, 'ended'],
    'a stack that failed' => [['error' => 'gone'], 500, 'no_answer'],
]);

it('reads a choice answered with the quality in force, by what became of it', function (string $disposition): void {
    expect(aChoiceAnsweredWith(whatAStackSaysOfItsQuality(disposition: $disposition)))->toEndWith(sprintf('|%s|as written', $disposition));
})->with(['pending', 'unchanged', 'recorded']);

it('reads a choice for music as what its service made of it', function (): void {
    expect(aChoiceAnsweredWith(whatAStackSaysOfAFormatChosen(), AReviewAgreedTo::preset('lossless', 'music')))
        ->toBe('music:music/Lossless/CD quality, nothing thrown away/FLAC/~300 MB/Some players need it converted|What is fetched from now on, and nothing already here|recorded|quality.asked.started|');
});

it('reads every way asking the music service can have gone', function (?array $outcome, string $said): void {
    expect(aChoiceAnsweredWith(whatAStackSaysOfAFormatChosen($outcome, 'rehearsed')))->toEndWith(sprintf('|rehearsed|%s', $said));
})->with([
    'nothing asked' => [null, 'quality.asked.nothing-asked|'],
    'not ready' => [['state' => 'not-started'], 'quality.asked.not-started|'],
    'refused' => [['state' => 'failed', 'detail' => 'Lidarr said no'], 'quality.asked.failed|Lidarr said no'],
    'a word this app has no word for, drawn as the shared wording' => [['state' => 'from-a-newer-stack'], 'words.something_else|'],
]);

it('refuses a choice answer it cannot read rather than drawing part of one', function (mixed $body): void {
    expect(aChoiceAnsweredWith($body))->toBe('refused:answer_unreadable');
})->with([
    'a failure with no reason' => [whatAStackSaysOfAFormatChosen(['state' => 'failed'])],
    'an outcome that is not a table' => [[...whatAStackSaysOfAFormatChosen(), 'data' => [...aFormatChoiceData(), 'outcome' => 'started']]],
    'a choice that is not a table' => [[...whatAStackSaysOfAFormatChosen(), 'data' => [...aFormatChoiceData(), 'choice' => 'Lossless']]],
    'a music answer whose data is not a table' => [['api_version' => 1, 'kind' => 'music', 'data' => 'Lossless']],
    'a music answer silent on what it changes' => [[...whatAStackSaysOfAFormatChosen(), 'data' => [...aFormatChoiceData(), 'changes' => ' ']]],
    'a music answer with no word on what it changes' => [[...whatAStackSaysOfAFormatChosen(), 'data' => array_diff_key(aFormatChoiceData(), ['changes' => true])]],
    'an answer of another kind' => [['api_version' => 1, 'kind' => 'config', 'data' => []]],
]);

it('says what stood in the way of a choice rather than that it was not made', function (): void {
    expect(howAChoiceCameBackAsText(gradersAnswering(['error' => 'down'], 503)->wouldBe(
        theMachineWhoseQualityIsChosen(),
        theSessionQualityIsChosenOn(),
        APresetToChoose::named('maximum', ''),
    )))->toBe('refused:no_answer');
});

it('stands in for a stack with payloads the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('QualityEnvelope', whatAStackSaysOfItsQuality(music: aFormatOnTheWire())))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('MusicEnvelope', whatAStackSaysOfAFormatChosen(['state' => 'failed', 'detail' => 'no'])))->toBe([]);
});
