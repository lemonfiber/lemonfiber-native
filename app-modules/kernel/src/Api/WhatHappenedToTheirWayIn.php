<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What a moment on record of how somebody gets in is a moment of. */
enum WhatHappenedToTheirWayIn
{
    /** They chose a password on the page their link opened. */
    case ChoseOnThePage;

    /** They chose a password in the app. */
    case ChoseInTheApp;

    /** They chose a password at the media server. */
    case ChoseAtTheMediaServer;

    /** They chose a password somewhere this app has no word for. */
    case ChoseSomewhere;

    /** They signed in with their one-time code. */
    case UsedTheirCode;

    /** They were invited, or given a new way in. */
    case WasInvited;

    /** Their link works until then, or did. */
    case TheirLinkEnds;

    /** The stack last tried whether their account opens. */
    case WasTried;

    /** Their account was locked after wrong passwords. */
    case WasLocked;

    /** The lock on their account is over then. */
    case TheLockEnds;

    /** What choosing a password there is a moment of. */
    public static function choosingAt(WhereAPasswordWasChosen $where): self
    {
        return match ($where) {
            WhereAPasswordWasChosen::Page => self::ChoseOnThePage,
            WhereAPasswordWasChosen::App => self::ChoseInTheApp,
            WhereAPasswordWasChosen::MediaServer => self::ChoseAtTheMediaServer,
            WhereAPasswordWasChosen::Something => self::ChoseSomewhere,
        };
    }
}
