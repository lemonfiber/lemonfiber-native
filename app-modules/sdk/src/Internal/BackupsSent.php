<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;

use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\TheBackupsThatStay;
use Modules\Kernel\Api\UninstallSaysNothing;
use Modules\Sdk\Api\Fields\ArchivesField;
use Modules\Sdk\Api\Fields\UninstallField;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireMoment;
use Modules\Sdk\Api\WireNumber;

/** The directory the backups lie in, as an uninstall and the list of what is kept both send it, read into the kernel's shape. */
final readonly class BackupsSent
{
    /**
     * The backups under a field, or none where the stack left it out.
     *
     * @param array<array-key, mixed> $table
     */
    public static function under(array $table, NamesAWireField $field, InvalidArgumentException $unreadable): TheBackupsThatStay
    {
        if (! array_key_exists($field->value, $table) || $table[$field->value] === null) {
            return TheBackupsThatStay::none();
        }

        $sent = $table[$field->value];

        if (! is_array($sent)) {
            throw $unreadable;
        }

        $newest = array_key_exists(UninstallField::Newest->value, $sent) && $sent[UninstallField::Newest->value] !== null
            ? Required::text($sent, UninstallField::Newest, $unreadable)
            : '';

        try {
            return TheBackupsThatStay::at(
                Required::text($sent, WireMoment::At, $unreadable),
                Required::number($sent, ArchivesField::Archives, $unreadable),
                Required::number($sent, WireNumber::Bytes, $unreadable),
                $newest,
                Required::text($sent, UninstallField::ByHand, $unreadable),
            );
        } catch (UninstallSaysNothing) {
            throw $unreadable;
        }
    }
}
