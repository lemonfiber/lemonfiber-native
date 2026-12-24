<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use function array_values;

use Modules\Design\View\Tone;
use Modules\Kernel\Api\AFilterPassedOver;
use Modules\Kernel\Api\AHeldMatch;
use Modules\Kernel\Api\AnAnnounceChannel;
use Modules\Kernel\Api\AnAnnounceFilter;
use Modules\Kernel\Api\HowAChannelStands;
use Modules\Kernel\Api\HowAReplayWent;
use Modules\Kernel\Api\HowLong;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheAnnounces;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatTheReplayCameTo;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereTheAnnouncesStand;
use Modules\Operator\Internal\ViewModels\AChannelAsShown;
use Modules\Operator\Internal\ViewModels\ACredentialTakenAsShown;
use Modules\Operator\Internal\ViewModels\AHeldMatchAsShown;
use Modules\Operator\Internal\ViewModels\AnAnnounceFilterAsShown;
use Modules\Operator\Internal\ViewModels\APassedOverAsShown;
use Modules\Operator\Internal\ViewModels\AReloadAsShown;
use Modules\Operator\Internal\ViewModels\AReplayAsShown;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;
use Modules\Operator\Internal\ViewModels\TheAnnouncesAsShown;

use function sprintf;

/**
 * Turns announce-driven grabbing as the stack answered it into what the announces screen draws, each channel, filter and held match as itself.
 */
final readonly class HowTheAnnouncesRead
{
    /** Where a filter's cap window is said, by the unit it is said in. */
    private const string WINDOW = 'announces.window.%s';

    /** Where a reload the watcher answered is said. */
    private const string RELOADED_LOADED = 'announces.reloaded.loaded';

    /** Where a reload the watcher did not answer is said. */
    private const string RELOADED_UNANSWERED = 'announces.reloaded.unanswered';

    /** This device no longer holds a session for that stack. */
    public function signedOut(): TheAnnouncesAsShown
    {
        return $this->without(HowTheReadingWent::theSessionEnded());
    }

    /** It did not answer, and this is what the operator met. */
    public function met(Obstacle $why): TheAnnouncesAsShown
    {
        return $this->without(HowTheReadingWent::somethingStopped($why));
    }

    /** The stack answered where its announce-driven grabbing stands. */
    public function these(TheAnnounces $announces, Instant $now): TheAnnouncesAsShown
    {
        $channels = [];

        foreach ($announces->channels() as $channel) {
            $channels[] = $this->channel($channel, $now);
        }

        $filters = [];

        foreach ($announces->filters() as $filter) {
            $filters[] = $this->filter($filter, $now);
        }

        $held = [];

        foreach ($announces->held() as $match) {
            $held[] = $this->held($match);
        }

        return new TheAnnouncesAsShown(
            HowTheReadingWent::itCameBack(),
            $announces->stands()->saidOnTheScreen(),
            $this->toneOf($announces->stands())->value,
            $announces->watcher(),
            HowTheAutomationsRead::proof($announces->proof(), $now),
            $channels,
            $filters,
            $held,
            $announces->unparsed(),
            $this->destinations($announces),
            $announces->reloaded()->either(
                loaded: static fn(int $filters): AReloadAsShown => new AReloadAsShown(self::RELOADED_LOADED, ['filters' => (string) $filters]),
                unanswered: static fn(string $why): AReloadAsShown => new AReloadAsShown(self::RELOADED_UNANSWERED, ['why' => $why]),
                notAsked: $this->noReload(...),
                something: static fn(): AReloadAsShown => new AReloadAsShown(TheWordsForSomethingElse::SAID, []),
            ),
            $this->replayed($announces->replayed()),
            $this->trackers($announces),
        );
    }

    /**
     * Each destination's credential, as drawn.
     *
     * @return list<ACredentialTakenAsShown>
     */
    private function destinations(TheAnnounces $announces): array
    {
        $destinations = [];

        foreach ($announces->destinations() as $destination) {
            $destinations[] = HowCrossSeedingReads::credential($destination->name(), $destination->stands());
        }

        return $destinations;
    }

    /**
     * Each tracker a channel announces, once, in the order the channels name them.
     *
     * @return list<string>
     */
    private function trackers(TheAnnounces $announces): array
    {
        $trackers = [];

        foreach ($announces->channels() as $channel) {
            $trackers[$channel->tracker()] = $channel->tracker();
        }

        return array_values($trackers);
    }

    private function without(HowTheReadingWent $went): TheAnnouncesAsShown
    {
        return new TheAnnouncesAsShown($went, '', Tone::Unknown->value, '', null, [], [], [], 0, [], $this->noReload(), $this->noReplay(), []);
    }

    private function noReload(): AReloadAsShown
    {
        return new AReloadAsShown('', []);
    }

    private function noReplay(): AReplayAsShown
    {
        return new AReplayAsShown('', [], Tone::Unknown->value, []);
    }

    private function toneOf(WhereTheAnnouncesStand $stands): Tone
    {
        return match ($stands) {
            WhereTheAnnouncesStand::Ready, WhereTheAnnouncesStand::Watching => Tone::Fine,
            WhereTheAnnouncesStand::Unproven, WhereTheAnnouncesStand::Holding => Tone::Attention,
            WhereTheAnnouncesStand::Degraded, WhereTheAnnouncesStand::Disconnected => Tone::Trouble,
            WhereTheAnnouncesStand::Something => Tone::Unknown,
        };
    }

    private function channel(AnAnnounceChannel $channel, Instant $now): AChannelAsShown
    {
        return new AChannelAsShown(
            $channel->name(),
            $channel->network(),
            $channel->tracker(),
            $channel->stands()->saidOnTheScreen(),
            $this->channelTone($channel->stands())->value,
            $this->since($channel->lastLine(), $now),
        );
    }

    private function channelTone(HowAChannelStands $stands): Tone
    {
        return match ($stands) {
            HowAChannelStands::Connected => Tone::Fine,
            HowAChannelStands::Disconnected => Tone::Trouble,
            HowAChannelStands::Something => Tone::Unknown,
        };
    }

    private function filter(AnAnnounceFilter $filter, Instant $now): AnAnnounceFilterAsShown
    {
        [$said, $tone] = match (true) {
            ! $filter->isEnabled() => ['announces.filter.disabled', Tone::Quiet],
            $filter->holdsAtItsCap() => ['announces.filter.holding', Tone::Attention],
            $filter->isSilent() => ['announces.filter.silent', Tone::Attention],
            default => ['announces.filter.enabled', Tone::Fine],
        };
        $shown = fn(?int $cap, HowLong $window): AnAnnounceFilterAsShown => new AnAnnounceFilterAsShown(
            $filter->name(),
            $said,
            $tone->value,
            $filter->destination(),
            $filter->grabs(),
            $cap,
            sprintf(self::WINDOW, $window->unit()->value),
            $window->howMany(),
            $this->since($filter->lastMatched(), $now),
        );

        return $filter->cap()->either(
            capped: static fn(int $grabs, int $windowSeconds): AnAnnounceFilterAsShown => $shown($grabs, HowLong::ofSeconds($windowSeconds)),
            uncapped: static fn(): AnAnnounceFilterAsShown => $shown(null, HowLong::ofSeconds(0)),
        );
    }

    private function held(AHeldMatch $match): AHeldMatchAsShown
    {
        return match (true) {
            $match->isHeldForSomethingElse() => new AHeldMatchAsShown($match->release(), $match->filter(), TheWordsForSomethingElse::SAID, []),
            $match->isCapped() => new AHeldMatchAsShown($match->release(), $match->filter(), 'announces.held_because.capped', ['filter' => $match->filter()]),
            default => new AHeldMatchAsShown($match->release(), $match->filter(), 'announces.held_because.unanswered', ['destination' => $match->destination(), 'why' => $match->why()]),
        };
    }

    private function replayed(WhatTheReplayCameTo $replayed): AReplayAsShown
    {
        return $replayed->either(
            caught: fn(string $filter): AReplayAsShown => $this->replay(HowAReplayWent::Caught, ['filter' => $filter]),
            uncaught: fn(AFilterPassedOver ...$passedOver): AReplayAsShown => $this->replay(HowAReplayWent::Uncaught, [], ...$passedOver),
            unparsed: fn(): AReplayAsShown => $this->replay(HowAReplayWent::Unparsed, []),
            unsupported: fn(string $why): AReplayAsShown => $this->replay(HowAReplayWent::Unsupported, ['why' => $why]),
            unanswered: fn(string $why): AReplayAsShown => $this->replay(HowAReplayWent::Unanswered, ['why' => $why]),
            notAsked: $this->noReplay(...),
            something: fn(): AReplayAsShown => $this->replay(HowAReplayWent::Something, []),
        );
    }

    /** @param array<string, string> $with */
    private function replay(HowAReplayWent $went, array $with, AFilterPassedOver ...$passedOver): AReplayAsShown
    {
        $shown = [];

        foreach ($passedOver as $filter) {
            $shown[] = new APassedOverAsShown($filter->filter(), $filter->why());
        }

        return new AReplayAsShown($went->saidOnTheScreen(), $with, $this->replayTone($went)->value, $shown);
    }

    private function replayTone(HowAReplayWent $went): Tone
    {
        return match ($went) {
            HowAReplayWent::Caught => Tone::Fine,
            HowAReplayWent::Uncaught => Tone::Quiet,
            HowAReplayWent::Unparsed, HowAReplayWent::Unsupported, HowAReplayWent::Unanswered => Tone::Attention,
            HowAReplayWent::Something => Tone::Unknown,
        };
    }

    private function since(WhenItSays $when, Instant $now): AgoAsShown
    {
        return $when->either(
            at: static fn(Instant $then): AgoAsShown => AgoAsShown::since($then, $now),
            unsaid: static fn(): AgoAsShown => AgoAsShown::saysNothing(),
        );
    }
}
