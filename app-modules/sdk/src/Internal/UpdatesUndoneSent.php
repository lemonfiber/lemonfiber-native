<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;

use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\AnUpdateUndone;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\AServiceGoingBack;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheUpdatesUndone;
use Modules\Sdk\Api\UndoWireField;
use Modules\Sdk\Api\WireField;

/** The update of a plugin a recorded change can undo, or that putting a run back undid, read into the kernel's shape; none where the stack said none. */
final readonly class UpdatesUndoneSent
{
    /** @param array<mixed> $row */
    public static function in(array $row, InvalidArgumentException $refused): TheUpdatesUndone
    {
        if (! array_key_exists(WireField::Update->value, $row) || $row[WireField::Update->value] === null) {
            return TheUpdatesUndone::these();
        }

        $update = $row[WireField::Update->value];

        return is_array($update) ? TheUpdatesUndone::these(self::update($update, $refused)) : throw $refused;
    }

    /** @param array<mixed> $update */
    private static function update(array $update, InvalidArgumentException $refused): AnUpdateUndone
    {
        $services = [];

        foreach (InTheOrderSent::rows(Required::rows($update, WireField::Services, $refused)) as $service) {
            $services[] = is_array($service) ? self::service($service, $refused) : throw $refused;
        }

        return AnUpdateUndone::of(
            APluginId::called(Required::text($update, WireField::Plugin, $refused)),
            Required::text($update, WireField::From, $refused),
            Required::text($update, WireField::To, $refused),
            ...$services,
        );
    }

    /** @param array<mixed> $service */
    private static function service(array $service, InvalidArgumentException $refused): AServiceGoingBack
    {
        $goingBack = AServiceGoingBack::to(
            ServiceId::called(Required::text($service, WireField::Service, $refused)),
            Optional::instant($service, UndoWireField::GoesBackTo, $refused),
        );

        return Required::flag($service, UndoWireField::Accounts, $refused) ? $goingBack->holdingTheAccounts() : $goingBack;
    }
}
