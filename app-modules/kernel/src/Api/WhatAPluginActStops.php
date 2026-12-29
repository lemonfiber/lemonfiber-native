<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Every running service a plugin's install, update or removal stops, whether or not it starts again.
 *
 * An install stops services that are not the plugin's own, to start them again;
 * an update stops the plugin's own beside those; a removal stops the plugin's
 * own for good.
 */
final readonly class WhatAPluginActStops
{
    /** The services the act in this answer stops, each once, or none where it is about no such act. */
    public static function in(ThePlugins $answer): Services
    {
        return $answer->either(
            listed: static fn(): Services => Services::none(),
            install: static fn(APluginInstall $install): Services => self::named($install->changing()->restarts()),
            update: static fn(AnUpdate $update): Services => self::named($update->interrupts())->and(self::named($update->install()->changing()->restarts())),
            removal: static fn(APluginRemoval $removal): Services => self::named($removal->interrupts()),
            proof: static fn(): Services => Services::none(),
            run: static fn(): Services => Services::none(),
        );
    }

    private static function named(PluginLines $lines): Services
    {
        $services = [];

        foreach ($lines as $line) {
            $services[] = ServiceId::called($line);
        }

        return Services::these(...$services);
    }
}
