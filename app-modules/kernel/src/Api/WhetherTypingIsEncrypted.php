<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Whether what somebody types on their personal link's page is encrypted on its way. */
enum WhetherTypingIsEncrypted
{
    /** It is. */
    case Encrypted;

    /** Somebody on the same network can read it. */
    case InTheClear;
}
