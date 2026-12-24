<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Closure;
use InvalidArgumentException;

use function is_array;

use Modules\Kernel\Api\ANamedCredential;
use Modules\Kernel\Api\HowACredentialStands;
use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\WireField;

/**
 * A credential an automation's read carries, as taken or not taken with why, and a list of them each under its name.
 */
final readonly class ACredentialRead
{
    /**
     * The credential under `$field`, its not-taken shape tagged `$notTaken`; a word its envelope does not give it is read as something, and a credential that cannot be read is refused with `$refused`.
     *
     * @param array<mixed> $table
     */
    public static function on(array $table, NamesAWireField $field, HowACredentialWasTaken $notTaken, InvalidArgumentException $refused): HowACredentialStands
    {
        $credential = Required::rows($table, $field, $refused);

        $said = TheWord::in(HowACredentialWasTaken::tryFrom(Required::text($credential, WireField::State, $refused)), HowACredentialWasTaken::Something);

        if ($said === $notTaken) {
            return HowACredentialStands::refused(Required::text($credential, WireField::Why, $refused));
        }

        return $said === HowACredentialWasTaken::Accepted ? HowACredentialStands::taken() : HowACredentialStands::something();
    }

    /**
     * Each named credential under `$field`, in the order sent; the entry at a position it cannot read is refused with what `$refused` builds for it.
     *
     * @param array<mixed>                            $table
     * @param Closure(int): InvalidArgumentException $refused
     *
     * @return list<ANamedCredential>
     */
    public static function each(array $table, NamesAWireField $field, InvalidArgumentException $missing, Closure $refused): array
    {
        $named = [];

        foreach (InTheOrderSent::rows(Required::rows($table, $field, $missing)) as $position => $row) {
            if (! is_array($row)) {
                throw $refused($position);
            }

            $named[] = ANamedCredential::of(
                Required::text($row, WireField::Name, $refused($position)),
                self::on($row, WireField::Credential, HowACredentialWasTaken::Refused, $refused($position)),
            );
        }

        return $named;
    }
}
