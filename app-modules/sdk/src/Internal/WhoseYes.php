<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

/** Whether somebody confirmed what is being sent. */
enum WhoseYes
{
    /** A person confirmed it, so confirming it again before an answer is the same attempt. */
    case APersons;

    /** Nobody confirmed it: it asks what an act would come to, or the app sends it by itself. */
    case Nobodys;
}
