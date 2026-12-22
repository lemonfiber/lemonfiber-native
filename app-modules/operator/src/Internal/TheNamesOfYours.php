<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use function array_key_exists;

use Modules\Kernel\Api\TheCredentialsHeld;

/**
 * What the credentials read calls each credential, by the setting it is held under, for a grant of the operator's own to be named by.
 *
 * A setting that read does not list, or a read that was not had, leaves the
 * credential called by its setting, which is still which one it is.
 */
final readonly class TheNamesOfYours
{
    /** @param array<string, string> $names the name of each credential, by its setting */
    public function __construct(private array $names = []) {}

    /** What each of these credentials is called. */
    public static function in(TheCredentialsHeld $held): self
    {
        $names = [];

        foreach ($held as $credential) {
            $names[$credential->setting()] = $credential->name();
        }

        return new self($names);
    }

    /** What the credential held under that setting is called. */
    public function of(string $setting): string
    {
        return array_key_exists($setting, $this->names) ? $this->names[$setting] : $setting;
    }
}
