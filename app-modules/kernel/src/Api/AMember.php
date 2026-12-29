<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * Somebody the media server holds an account for, by name, whether they have taken it up, and where they stand.
 *
 * Two constructors rather than a flag, for {@see AnInvitation}'s reason. An
 * account nobody has claimed is not a member who is absent: an invitation may
 * still be out for it, or lemonfiber may have none, and where it stands says
 * which.
 */
final readonly class AMember
{
    /** What an account nobody has claimed is said as, where the stack says it works. */
    private const string UNCLAIMED = 'stacks.invitation.member.unclaimed';

    /** The same, where it is switched off. */
    private const string UNCLAIMED_AND_OFF = 'stacks.invitation.member.unclaimed_and_off';

    private function __construct(private string $name, private bool $joined, private WhereAMemberStands $stands, private HowAMemberGetsIn $getsIn) {}

    /** Somebody who has claimed their account, standing where the stack said; a blank name is refused. */
    public static function joined(string $name, WhereAMemberStands $stands = WhereAMemberStands::Active): self
    {
        return new self(self::named($name), joined: true, stands: $stands, getsIn: HowAMemberGetsIn::unsaid());
    }

    /** An account nobody has claimed, standing where the stack said; a blank name is refused. */
    public static function stillInvited(string $name, WhereAMemberStands $stands = WhereAMemberStands::Invited): self
    {
        return new self(self::named($name), joined: false, stands: $stands, getsIn: HowAMemberGetsIn::unsaid());
    }

    /** The same member, getting in that way. */
    public function gettingIn(HowAMemberGetsIn $getsIn): self
    {
        return new self($this->name, $this->joined, $this->stands, $getsIn);
    }

    /** Whether where they stand is more than how they get in already says: a lapsed, declined or switched-off account, or no word on how. */
    public function standingSaysMore(): bool
    {
        return $this->getsIn->inTheStacksWords() === '' || $this->stands !== ($this->joined ? WhereAMemberStands::Active : WhereAMemberStands::Invited);
    }

    /** How they get in, as only the operator is told it. */
    public function getsIn(): HowAMemberGetsIn
    {
        return $this->getsIn;
    }

    /** The name their account is held under. */
    public function name(): string
    {
        return $this->name;
    }

    /** Whether they have claimed it, as the stack said. */
    public function hasJoined(): bool
    {
        return $this->joined;
    }

    /** Where they stand: invited, lapsed, declined, in the household, or switched off. */
    public function stands(): WhereAMemberStands
    {
        return $this->stands;
    }

    /** The catalogue key for where they stand; an account nobody has claimed is never said to be somebody in the household. */
    public function saidOnTheScreen(): string
    {
        if ($this->joined) {
            return $this->stands->saidOnTheScreen();
        }

        return match ($this->stands) {
            WhereAMemberStands::Active => self::UNCLAIMED,
            WhereAMemberStands::Suspended => self::UNCLAIMED_AND_OFF,
            WhereAMemberStands::Invited, WhereAMemberStands::Lapsed, WhereAMemberStands::Declined, WhereAMemberStands::Something => $this->stands->saidOnTheScreen(),
        };
    }

    /** The name, refused where it is blank. */
    private static function named(string $name): string
    {
        if (trim($name) === '') {
            throw InvitationSaysNothing::about('name');
        }

        return $name;
    }
}
