<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use function array_key_exists;
use function is_array;

use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\Forms;
use Modules\Kernel\Api\HowItHasBeenWaking;
use Modules\Kernel\Api\HowItWakes;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Unattended;
use Modules\Sdk\Api\Fields\HostingField;
use Modules\Sdk\Api\HostingIsUnreadable;
use Modules\Sdk\Api\WireField;
use Modules\Sdk\Api\WireMoment;

/** How one hosted command has been waking, whether it is installed with forms, and the forms a guard guards, read out of its row onto the command. */
final readonly class HowACommandWakesSent
{
    /** @param array<mixed> $row */
    public static function onto(Unattended $command, array $row, int $position): Unattended
    {
        $refused = HostingIsUnreadable::said(HostingField::Wakes, $position);
        $wakes = self::table($row, HostingField::Wakes, $refused);
        $guarding = $command->guarding(self::guarded($row, HostingIsUnreadable::said(WireField::Forms, $position)));

        if (Required::flag($row, HostingField::TakesForms, HostingIsUnreadable::said(HostingField::TakesForms, $position))) {
            $guarding = $guarding->installedWithForms();
        }

        return $wakes === [] ? $guarding : $guarding->waking(self::waking($wakes, $refused));
    }

    /**
     * The forms a guard guards, each required to be named.
     *
     * @param array<mixed> $row
     */
    private static function guarded(array $row, HostingIsUnreadable $refused): Forms
    {
        $forms = [];

        foreach (Optional::texts($row, WireField::Forms, $refused) as $named) {
            $forms[] = Required::isText($named) ? Form::called($named) : throw $refused;
        }

        return Forms::these(...$forms);
    }

    /** @param array<mixed> $wakes */
    private static function waking(array $wakes, HostingIsUnreadable $refused): HowItHasBeenWaking
    {
        $state = TheWord::in(HowItWakes::tryFrom(Required::text($wakes, WireField::State, $refused)), HowItWakes::Something);
        $waking = HowItHasBeenWaking::told($state, Optional::instant($wakes, HostingField::LastCompleted, $refused));
        $missed = self::table($wakes, HostingField::Missed, $refused);

        return $missed === [] ? $waking : HowItHasBeenWaking::comingToNothing(
            $waking,
            Instant::atEpochSeconds(Required::number($missed, WireMoment::At, $refused)),
            Required::text($missed, WireField::Why, $refused),
        );
    }

    /**
     * A table the row may leave out, empty where it did.
     *
     * @param  array<mixed> $table
     * @return array<mixed>
     */
    private static function table(array $table, HostingField $field, HostingIsUnreadable $refused): array
    {
        if (! array_key_exists($field->value, $table) || $table[$field->value] === null) {
            return [];
        }

        return is_array($table[$field->value]) && $table[$field->value] !== [] ? $table[$field->value] : throw $refused;
    }
}
