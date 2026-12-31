<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function implode;
use function intdiv;
use function is_string;

use JsonSerializable;

use function max;
use function mb_str_split;
use function mb_strlen;
use function mb_strtolower;
use function parse_url;

use const PHP_URL_SCHEME;

use SensitiveParameter;

use function trim;

/**
 * What an invitation or a reset hands somebody to get in with: their personal link, and a one-time code where one was asked for.
 *
 * Whoever holds either gets in as that person, so neither is dumped, encoded or serialised.
 */
final readonly class AWayIn implements JsonSerializable
{
    private const string HIDDEN = '(a way in, hidden)';

    private const string BETWEEN_GROUPS = ' ';

    private function __construct(
        #[SensitiveParameter]
        private string $link,
        private ?Instant $until,
        private WhetherTypingIsEncrypted $typing,
        #[SensitiveParameter]
        private string $code,
    ) {}

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['wayIn' => self::HIDDEN];
    }

    /** @return array<string, mixed> */
    public function __serialize(): array
    {
        throw MustNotLeaveThisProcess::aWayIn();
    }

    /** @param array<string, mixed> $data */
    public function __unserialize(array $data): void
    {
        throw MustNotLeaveThisProcess::aWayIn();
    }

    public function jsonSerialize(): string
    {
        return self::HIDDEN;
    }

    /** By that personal link, until then; a blank link is refused, and one that is not `https` is in the clear whatever was said of it. */
    public static function by(#[SensitiveParameter] string $link, Instant $until, WhetherTypingIsEncrypted $typing): self
    {
        if (trim($link) === '') {
            throw InvitationSaysNothing::about('link');
        }

        return new self($link, $until, self::isReachedEncrypted($link) ? $typing : WhetherTypingIsEncrypted::InTheClear, '');
    }

    /** Nothing to get in with, as on a rehearsal or for somebody already in. */
    public static function none(): self
    {
        return new self('', null, WhetherTypingIsEncrypted::InTheClear, '');
    }

    /** That way in, with that one-time code beside it; a blank code is refused. */
    public static function withACode(self $wayIn, #[SensitiveParameter] string $code): self
    {
        if (trim($code) === '') {
            throw InvitationSaysNothing::about('code');
        }

        return new self($wayIn->link, $wayIn->until, $wayIn->typing, $code);
    }

    /**
     * What the link comes to, or that there is none.
     *
     * @template TLink of object
     * @template TNone of object
     *
     * @param Closure(string, Instant, WhetherTypingIsEncrypted): TLink $by
     * @param Closure(): TNone                                          $none
     *
     * @return TLink|TNone
     */
    public function link(Closure $by, Closure $none): object
    {
        return $this->until instanceof Instant ? $by($this->link, $this->until, $this->typing) : $none();
    }

    /** Whether there is a personal link, which opens a page where they choose their password or decline. */
    public function isByALink(): bool
    {
        return $this->until instanceof Instant;
    }

    /** The one-time code in two halves, to read it off a screen and type it, or empty where none was asked for. */
    public function code(): string
    {
        return $this->code === '' ? '' : implode(self::BETWEEN_GROUPS, mb_str_split($this->code, max(1, intdiv(mb_strlen($this->code), 2))));
    }

    private static function isReachedEncrypted(#[SensitiveParameter] string $link): bool
    {
        $said = parse_url($link, PHP_URL_SCHEME);

        return is_string($said) && mb_strtolower($said) === Scheme::Https->value;
    }
}
