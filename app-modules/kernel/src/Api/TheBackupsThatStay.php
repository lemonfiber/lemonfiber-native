<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * The directory a stack's backups lie in, which a removal leaves with everything in it.
 *
 * The archives in it hold credentials, always. Where the stack says nothing of
 * them there is nothing to draw, which {@see areSaid()} says.
 */
final readonly class TheBackupsThatStay
{
    private function __construct(private string $where, private int $archives, private int $bytes, private string $newest, private string $byHand) {}

    /** The stack said nothing of any backups. */
    public static function none(): self
    {
        return new self('', 0, 0, '', '');
    }

    /** These, in this directory; a blank place or way to remove them, or a figure below none, is refused. */
    public static function at(string $where, int $archives, int $bytes, string $newest, string $byHand): self
    {
        foreach (['at' => $where, 'by_hand' => $byHand] as $field => $said) {
            if (trim($said) === '') {
                throw UninstallSaysNothing::about($field);
            }
        }

        foreach (['archives' => $archives, 'bytes' => $bytes] as $field => $said) {
            if ($said < 0) {
                throw UninstallSaysNothing::outside($field, $said);
            }
        }

        return new self($where, $archives, $bytes, $newest, $byHand);
    }

    /** Whether the stack said anything of them. */
    public function areSaid(): bool
    {
        return $this->where !== '';
    }

    /** The directory they lie in. */
    public function where(): string
    {
        return $this->where;
    }

    /** How many archives it holds. */
    public function archives(): int
    {
        return $this->archives;
    }

    /** What everything in it occupies. */
    public function bytes(): int
    {
        return $this->bytes;
    }

    /** The archive made last, by its path, or nothing where there is none. */
    public function newest(): string
    {
        return $this->newest;
    }

    /** How to remove the directory for good. */
    public function byHand(): string
    {
        return $this->byHand;
    }
}
