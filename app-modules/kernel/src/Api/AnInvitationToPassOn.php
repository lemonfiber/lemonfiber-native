<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function implode;
use function sprintf;
use function trim;

/**
 * An invitation put into words for the operator to pass on through the device's own sharing.
 *
 * A covering sentence this app writes, then the address exactly as the stack
 * sent it, then the stack's caution about that address where it has one, then
 * its join link under a sentence of this app's where it gave one. The address
 * and its caution are read off the {@see AnInvitationToHand} rather than passed
 * in, so the text cannot carry an address the stack did not give, and the
 * caution travels wherever the address goes.
 */
final readonly class AnInvitationToPassOn
{
    private function __construct(private AnInvitationToHand $toHand, private string $covering, private string $joining, private AWayIn $wayIn, private string $after = '', private string $typing = '', private string $keep = '') {}

    /**
     * The invitation, under a covering sentence, with the sentence that leads to
     * its join link; a blank sentence is refused.
     */
    public static function of(AnInvitationToHand $toHand, string $covering, string $joining): self
    {
        foreach (['covering' => $covering, 'joining' => $joining] as $which => $sentence) {
            if (trim($sentence) === '') {
                throw InvitationSaysNothing::about($which);
            }
        }

        return new self($toHand, $covering, $joining, AWayIn::none());
    }

    /**
     * That message, opening the personal link instead of the address, which follows under a sentence of its own.
     *
     * The one-time code goes along only under a sentence of its own, and stays
     * out where that sentence is empty. The text ends by asking to keep it to
     * themselves; a blank sentence for either is refused.
     */
    public static function openingThePage(self $message, AWayIn $wayIn, string $after, string $keep, string $typing = ''): self
    {
        foreach (['after' => $after, 'keep' => $keep] as $which => $sentence) {
            if (trim($sentence) === '') {
                throw InvitationSaysNothing::about($which);
            }
        }

        return new self($message->toHand, $message->covering, $message->joining, $wayIn, $after, $typing, $keep);
    }

    /** What the sheet shows it as, which is the name it is for. */
    public function named(): string
    {
        return $this->toHand->name();
    }

    /**
     * The whole of what is handed over: the covering sentence, what it opens, its
     * caution and its join link, each where the stack gave one.
     */
    public function text(): string
    {
        $address = $this->toHand->address();
        $page = $this->wayIn->link(
            by: static fn(string $link): AnAddressToHand => AnAddressToHand::at($link, ''),
            none: AnAddressToHand::none(...),
        )->url();
        $parts = $page === ''
            ? [$this->covering, $address->url()]
            : [$this->covering, $page, sprintf("%s\n%s", $this->after, $address->url())];

        if ($address->caution() !== '') {
            $parts[] = $address->caution();
        }

        if ($address->join() !== '') {
            $parts[] = sprintf("%s\n%s", $this->joining, $address->join());
        }

        if ($this->typing !== '' && $this->wayIn->code() !== '') {
            $parts[] = sprintf("%s\n%s", $this->typing, $this->wayIn->code());
        }

        if ($page !== '') {
            $parts[] = $this->keep;
        }

        return implode("\n\n", $parts);
    }
}
