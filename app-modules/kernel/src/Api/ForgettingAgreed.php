<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The operator's yes to removing everything lemonfiber keeps, given against the listing that showed what would go.
 */
final readonly class ForgettingAgreed
{
    private function __construct(private TheForgetting $shown, private string $unseen) {}

    /** The yes to this listing; a listing that is not awaiting a yes, or that stands in a word this app has no word for, is refused. */
    public static function after(TheForgetting $shown): self
    {
        if (! $shown->got()->isOffered()) {
            throw NotAWordToSend::for('state of forgetting');
        }

        if (! $shown->got()->awaitsTheYes()) {
            throw ForgettingWasNotShown::first();
        }

        return new self($shown, '');
    }

    /** The yes to this listing though the stack cannot tell whether a service still runs; a listing the stack gave no name is refused. */
    public static function unseen(TheForgetting $shown): self
    {
        $listing = self::after($shown)->shown->listed()->takes()->running()->listing();

        return $listing === '' ? throw ForgettingWasNotShown::first() : new self($shown, $listing);
    }

    /** The name of the listing agreed to without knowing what runs, or empty for the ordinary yes. */
    public function listingUnseen(): string
    {
        return $this->unseen;
    }

    /** The listing the yes was given against. */
    public function shown(): TheForgetting
    {
        return $this->shown;
    }
}
