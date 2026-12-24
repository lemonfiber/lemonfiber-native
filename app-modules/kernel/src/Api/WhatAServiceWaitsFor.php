<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use Closure;

use function trim;

/**
 * One thing a service held back waits for, never with its value: a setting, with its choices where it lists them and what it is for where the stack says; a secret; the service it runs through, or the service of its plugin it runs beside, each held back itself; or something the stack names in a word this app has no word for.
 */
final readonly class WhatAServiceWaitsFor
{
    /** @param list<string> $choices */
    private function __construct(private KindOfThingWaitedFor $is, private string $named, private array $choices, private WhatItIsFor $description) {}

    /** A setting only the operator holds, or one holding a value outside its choices, with the values it accepts where it lists any; a blank name is refused. */
    public static function aSetting(string $setting, string ...$choices): self
    {
        return new self(KindOfThingWaitedFor::Setting, self::named($setting), array_values($choices), WhatItIsFor::nothing());
    }

    /** A secret nobody has entered, by its name in the secret store; a blank name is refused. */
    public static function aSecret(string $secret): self
    {
        return new self(KindOfThingWaitedFor::Secret, self::named($secret), [], WhatItIsFor::nothing());
    }

    /** The same setting waited for, saying what it is for as the stack wrote it; a secret or a service says nothing more. */
    public function describedAs(WhatItIsFor $description): self
    {
        return $this->is === KindOfThingWaitedFor::Setting ? new self($this->is, $this->named, $this->choices, $description) : $this;
    }

    /** What the setting waited for is for, or nothing where the stack says nothing or it is not a setting. */
    public function description(): WhatItIsFor
    {
        return $this->description;
    }

    /** The service it runs through, held back itself. */
    public static function aService(ServiceId $service): self
    {
        return new self(KindOfThingWaitedFor::Service, $service->named(), [], WhatItIsFor::nothing());
    }

    /** The service of its plugin it runs beside, held back itself. */
    public static function aServiceBeside(ServiceId $service): self
    {
        return new self(KindOfThingWaitedFor::Beside, $service->named(), [], WhatItIsFor::nothing());
    }

    /** Something the stack names in a word this app has no word for, carrying nothing more. */
    public static function something(): self
    {
        return new self(KindOfThingWaitedFor::Something, '', [], WhatItIsFor::nothing());
    }

    /**
     * Say what happens for each of the five, and get back what you built.
     *
     * @template TSetting of object
     * @template TSecret of object
     * @template TService of object
     * @template TBeside of object
     * @template TSomething of object
     *
     * @param  Closure(string, list<string>): TSetting $setting
     * @param  Closure(string): TSecret                $secret
     * @param  Closure(ServiceId): TService            $service
     * @param  Closure(ServiceId): TBeside             $beside
     * @param  Closure(): TSomething                   $something
     * @return TSetting|TSecret|TService|TBeside|TSomething
     */
    public function either(Closure $setting, Closure $secret, Closure $service, Closure $beside, Closure $something): object
    {
        return match ($this->is) {
            KindOfThingWaitedFor::Setting => $setting($this->named, $this->choices),
            KindOfThingWaitedFor::Secret => $secret($this->named),
            KindOfThingWaitedFor::Service => $service(ServiceId::called($this->named)),
            KindOfThingWaitedFor::Beside => $beside(ServiceId::called($this->named)),
            KindOfThingWaitedFor::Something => $something(),
        };
    }

    /** Whether it is this setting. */
    public function isTheSetting(ASetting $setting): bool
    {
        return $this->is === KindOfThingWaitedFor::Setting && $this->named === $setting->name();
    }

    private static function named(string $named): string
    {
        if (trim($named) === '') {
            throw SettingSaysNothing::about('waits for');
        }

        return trim($named);
    }
}
