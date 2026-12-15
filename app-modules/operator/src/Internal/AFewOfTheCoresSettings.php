<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\TheCopySettings;
use Modules\Kernel\Api\ThePlaybackSettings;
use Modules\Kernel\Api\TheSettingsRead;

/** Each few of the core's settings a screen of their own reads and changes, with what that screen says of them. */
enum AFewOfTheCoresSettings
{
    /** How a running backup or restore goes: {@see TheCopySettings}. */
    case TheCopies;

    /** Whose viewing is kept, and for how long: {@see ThePlaybackSettings}. */
    case CountingPlayback;

    /** Those of the few a listing holds, in the order it lists them. */
    public function in(TheSettingsRead $read): TheSettingsRead
    {
        return match ($this) {
            self::TheCopies => TheCopySettings::in($read),
            self::CountingPlayback => ThePlaybackSettings::in($read),
        };
    }

    /** The key of what the screen is called. */
    public function heading(): string
    {
        return match ($this) {
            self::TheCopies => 'navigation.menu.copies_run',
            self::CountingPlayback => 'playback.settings.title',
        };
    }

    /**
     * The keys of what the screen says above the few, first what they are for.
     *
     * @return list<string>
     */
    public function introduced(): array
    {
        return match ($this) {
            self::TheCopies => ['stacks.copy.settings.of'],
            self::CountingPlayback => ['playback.settings.member_history', 'playback.settings.while_off'],
        };
    }

    /** The key of what the screen says where the stack lists none of them. */
    public function none(): string
    {
        return match ($this) {
            self::TheCopies => 'stacks.copy.settings.none',
            self::CountingPlayback => 'playback.settings.none',
        };
    }
}
