<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What a change to the line came to at the download clients. */
enum WhatTheClientsMadeOfIt
{
    /** One of them did not answer, or in a word this app has none for, so what it holds to is not known. */
    case Unanswered;

    /** Every one answered, and one does not do what it was asked. */
    case Missed;

    /** Every one does what it was asked, and one is fetching nothing. */
    case Stopped;

    /** Every one answered, fetches and does what it was asked. */
    case Kept;
}
