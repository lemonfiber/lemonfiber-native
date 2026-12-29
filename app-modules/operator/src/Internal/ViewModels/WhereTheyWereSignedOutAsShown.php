<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** Where a reset signs somebody out, in the stack's sentences: together before the yes, and by how it went after it. */
final readonly class WhereTheyWereSignedOutAsShown
{
    /**
     * @param list<string> $would     what it would do at each place, on a rehearsal
     * @param list<string> $signedOut each place they are signed out of
     * @param list<string> $stillIn   each place they are still signed in at
     * @param list<string> $notKnown  each place it could not be told of, one answered in a word this app does not know among them
     */
    public function __construct(
        public array $would,
        public array $signedOut,
        public array $stillIn,
        public array $notKnown,
    ) {}
}
