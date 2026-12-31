<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What became of the files a curator was asked to delete, with what still stands or why it could not be read. */
final readonly class WhatBecameOfTheFiles
{
    private function __construct(private HowADeletionEnded $ended, private TheFilesHeld $standing) {}

    /** It ended so, with nothing more to say of it. */
    public static function ended(HowADeletionEnded $ended): self
    {
        return new self($ended, TheFilesHeld::uncounted(''));
    }

    /** These still stand where they were. */
    public static function kept(TheFilesHeld $standing): self
    {
        return new self(HowADeletionEnded::Kept, $standing);
    }

    /** Whether they are gone could not be read, and why. */
    public static function unread(string $why): self
    {
        return new self(HowADeletionEnded::Unread, TheFilesHeld::uncounted($why));
    }

    public function how(): HowADeletionEnded
    {
        return $this->ended;
    }

    /** What still stands, or why that is not known. */
    public function standing(): TheFilesHeld
    {
        return $this->standing;
    }
}
