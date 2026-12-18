<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use function hash;

use Modules\Design\Api\ATap;
use Modules\Kernel\Api\AtAGlance;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\TheSigners;
use Modules\Operator\Internal\ViewModels\ASignerAsShown;

use function preg_replace;

/**
 * The keys the operator named for a plugin's images, one line each, in the order named.
 */
final readonly class HowTheSignersRead
{
    /** @return list<ASignerAsShown> */
    public function these(TheSigners $signers): array
    {
        $shown = [];

        foreach ($signers as $at => $signer) {
            $forget = ATap::calling('forgetTheKey', $at)->written();
            $shown[] = $signer->either(
                key: static fn(string $pem): ASignerAsShown => new ASignerAsShown('plugins.keys.a_key', ['key' => $pem], $forget, 'plugins.keys.forget_the_key', ['glance' => self::glanceAt($pem)]),
                identity: static fn(string $issuer, string $subject, string $repository): ASignerAsShown => new ASignerAsShown('plugins.keys.an_identity', ['subject' => $subject, 'issuer' => $issuer, 'repository' => $repository], $forget, 'plugins.keys.forget_the_identity', ['subject' => $subject, 'issuer' => $issuer]),
            );
        }

        return $shown;
    }

    /** A key's material folded into the few characters that tell it apart from another, armour and spacing left out. */
    private static function glanceAt(string $pem): string
    {
        return AtAGlance::of(Fingerprint::of(hash('sha256', (string) preg_replace('/-----[A-Z ]+-----|\s+/', '', $pem))))->shown();
    }
}
