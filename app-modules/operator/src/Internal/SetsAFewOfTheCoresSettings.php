<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\ASetting;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheServicesSettings;
use Modules\Operator\Internal\Presenters\HowAFewOfTheCoresSettingsRead;
use Modules\Operator\Internal\ViewModels\AFewOfTheCoresSettingsShown;

/**
 * A screen of a few of the core's settings: each drawn with its value where the operator set one, or as the stack's default, and changed through {@see ChangesASetting}, which the screen uses beside this.
 *
 * Only the few may be changed. The stream's settings replace what was read.
 */
trait SetsAFewOfTheCoresSettings
{
    public const string TEMPLATE = 'operator::a-few-of-the-cores-settings';

    /** Every setting and secret, as last read or heard. */
    public ?TheServicesSettings $read = null;

    /** The few, once this frame has asked. Public for {@see Screens\WhatIsRunningHere::$answered}'s reason. */
    public ?AFewOfTheCoresSettingsShown $answered = null;

    /** Which few this screen reads and changes. */
    abstract public function theFew(): AFewOfTheCoresSettings;

    /** Read the settings again. */
    public function again(): void
    {
        $this->answered = null;
        $this->read = null;
    }

    /** The few, asked once per frame after where a change has got to and what the stream said. */
    public function answer(): AFewOfTheCoresSettingsShown
    {
        $this->howItIsGoing();
        $this->hearTheSettings();

        return $this->answered ??= $this->asked();
    }

    /** The one of the few of that name, as last read, or none. */
    protected function itsSetting(string $setting): ?ASetting
    {
        $found = null;

        foreach ($this->read instanceof TheServicesSettings ? $this->theFew()->in($this->read->settings()) : [] as $held) {
            $found = $held->name() === $setting ? $held : $found;
        }

        return $found;
    }

    private function asked(): AFewOfTheCoresSettingsShown
    {
        $stack = $this->stack();
        $reads = new HowAFewOfTheCoresSettingsRead($this->theFew());

        return $this->storage->resume($stack->id())->either(
            held: function (Session $session) use ($stack, $reads): AFewOfTheCoresSettingsShown {
                $read = $this->read;

                if ($read instanceof TheServicesSettings) {
                    return $reads->these($read);
                }

                return $this->tuning->readOn($stack, $session)->either(
                    found: function (TheServicesSettings $settings) use ($reads): AFewOfTheCoresSettingsShown {
                        $this->read = $settings;

                        return $reads->these($settings);
                    },
                    met: $this->lettingGoIfRefused($stack, $session, $reads->met(...)),
                );
            },
            notHeld: static fn(): AFewOfTheCoresSettingsShown => $reads->signedOut(),
        );
    }
}
