<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use function is_string;

use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationToPassOn;

/** Handing an invitation to the phone's own sharing, in words of this app's around what the stack gave. */
trait PassesAnInvitationOn
{
    /** The catalogue key for what handing it over came to, where it has been. */
    public ?string $passedOn = null;

    /** Whether the one-time code goes along in the message. */
    public bool $theCodeGoesAlong = false;

    public function theCodeGoesAlongTurned(): void
    {
        $this->theCodeGoesAlong = ! $this->theCodeGoesAlong;
    }

    /** Hand the invitation to the phone's own sharing; a tap with nothing to hand over does nothing. */
    public function passOn(): void
    {
        $invitation = $this->invitation;

        if (! $invitation instanceof AnInvitation || $invitation->wasRehearsed() || ! $invitation->standing()->leavesSomethingToHandOver()) {
            return;
        }

        $this->passedOn = $this->sharing->passOn($this->inWords($invitation))->either(
            over: static fn(): WhatTheSheetSaid => new WhatTheSheetSaid('stacks.invitation.passed_on'),
            refused: static fn(): WhatTheSheetSaid => new WhatTheSheetSaid('stacks.invitation.not_passed_on'),
        )->said;
    }

    private function inWords(AnInvitation $invitation): AnInvitationToPassOn
    {
        $toHand = $invitation->toHand();
        $named = ['name' => $toHand->name(), 'stack' => $this->stack()->name()->shown()];
        $accepting = $invitation->accepting();

        if ($accepting->isElsewhere()) {
            return AnInvitationToPassOn::of(
                $toHand,
                $this->catalogue->choice('stacks.invitation.elsewhere.covering', $toHand->hours(), [...$named, 'host' => $accepting->host()]),
                $this->sentence('stacks.invitation.joining', $named),
            );
        }

        $hasAPage = $invitation->wayIn()->isByALink();
        $message = AnInvitationToPassOn::of(
            $toHand,
            $this->catalogue->choice($hasAPage ? 'stacks.invitation.page.covering' : 'stacks.invitation.covering', $toHand->hours(), $named),
            $this->sentence($hasAPage ? 'stacks.invitation.page.joining' : 'stacks.invitation.joining', $named),
        );

        return $hasAPage
            ? AnInvitationToPassOn::openingThePage($message, $invitation->wayIn(), $this->sentence('stacks.invitation.page.after', $named), $this->sentence('stacks.invitation.page.keep', $named), $this->theCodeGoesAlong ? $this->sentence('stacks.invitation.one_time.covering', $named) : '')
            : $message;
    }

    /** @param array<string, string> $named */
    private function sentence(string $key, array $named): string
    {
        $said = $this->catalogue->get($key, $named);

        return is_string($said) ? $said : $key;
    }
}
