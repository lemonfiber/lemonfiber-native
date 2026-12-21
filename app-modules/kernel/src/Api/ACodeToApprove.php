<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use SensitiveParameter;

use function trim;

/**
 * A sign-in code as the stack issued it: the code, where it is approved, when it lapses, and the handle that finishes it.
 *
 * The code is shown to the member who approves it and printed nowhere else: a
 * dump says what it is and not the code.
 */
final readonly class ACodeToApprove
{
    private function __construct(
        public string $code,
        public AnAddressToHand $approveAt,
        public Instant $lapses,
        public AWaitingCode $waiting,
    ) {}

    /**
     * What a dump shows: the code hidden, and when it lapses.
     *
     * @return array<string, int|string>
     */
    public function __debugInfo(): array
    {
        return ['code' => '(a sign-in code, hidden)', 'lapses' => $this->lapses->epochSeconds()];
    }

    /** The code the stack issued, refused where it said nothing to approve or nowhere to approve it. */
    public static function issued(#[SensitiveParameter] string $code, string $approveAt, Instant $lapses, AWaitingCode $waiting): self
    {
        if (trim($code) === '') {
            throw TheDoorSaysNothing::about('code');
        }

        return new self($code, AnAddressToHand::at($approveAt, ''), $lapses, $waiting);
    }
}
